<?php

namespace App\Services\Access;

use App\Models\Practice;
use App\Models\PracticeMembership;
use App\Models\Practitioner;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class StaffInvitations
{
    /**
     * Create (or replace) a pending invitation in the current practice.
     *
     * @return array{invitation: StaffInvitation, link: ?string} link is returned only in development mode.
     */
    public function create(array $data): array
    {
        Gate::authorize('team');
        $actor = app(CurrentPractice::class)->resolve();
        if ($data['role'] === 'owner') Gate::authorize('ownership');
        $mode = app(StaffOnboarding::class)->mode();
        abort_if($mode === 'unavailable', 503, __('team.unavailable'));
        $email = Str::lower(trim($data['email']));
        // Conservative: an existing account is never attached to another practice by email match.
        if (User::where('email', $email)->exists()) throw ValidationException::withMessages(['email' => __('team.email_exists')]);
        $token = bin2hex(random_bytes(32));
        $link = app(AccountLinks::class)->url('team.activate', ['locale' => $data['locale'], 'token' => $token]);
        $audit = app(AuditLogger::class);
        try {
            $invitation = DB::transaction(function () use ($data, $actor, $email, $token, $link, $mode, $audit) {
                $practice = Practice::whereKey($actor->practice_id)->lockForUpdate()->firstOrFail();
                foreach (StaffInvitation::where('practice_id', $practice->id)->where('email', $email)->where('status', 'pending')->lockForUpdate()->get() as $previous) {
                    // Creating a replacement also revokes the previous grant: apply the same
                    // ownership rule as the explicit revoke and reissue endpoints.
                    if ($previous->role === 'owner') Gate::authorize('ownership');
                    $previous->update(['status' => $previous->expires_at->isPast() ? 'expired' : 'revoked']);
                    if ($previous->status === 'revoked') $audit->record('team.invitation_revoked', $previous);
                }
                $invitation = StaffInvitation::create([
                    'practice_id' => $practice->id, 'name' => $data['name'], 'email' => $email, 'role' => $data['role'],
                    'profession' => $data['profession'] ?? null, 'registration_number' => $data['registration_number'] ?? null,
                    'locale' => $data['locale'], 'token_hash' => hash('sha256', $token), 'status' => 'pending',
                    'delivery' => $mode === 'email' ? 'email' : 'development_link',
                    'expires_at' => now()->addHours(config('team.invitation_hours')), 'invited_by_user_id' => $actor->user_id,
                ]);
                $audit->record('team.invitation_created', $invitation);
                if ($mode === 'email') {
                    // Sent last inside the transaction: a failed send rolls the invitation back, so no
                    // pending row can exist for a link nobody received. Not queued: a queued job would
                    // persist the bearer link in the jobs table.
                    if (! app(AccountMail::class)->sendInvitation($email, $link, $data['locale'], $practice->name, $data['role'])) {
                        throw new InvitationDeliveryFailed;
                    }
                    $audit->record('team.invitation_delivery_queued', $invitation);
                }

                return $invitation;
            });
        } catch (InvitationDeliveryFailed) {
            $audit->record('team.invitation_delivery_failed', required: false);
            throw ValidationException::withMessages(['invitation' => __('team.delivery_failed')]);
        }

        return ['invitation' => $invitation, 'link' => $mode === 'development' ? $link : null];
    }

    public function revoke(string $publicId): void
    {
        Gate::authorize('team');
        $actor = app(CurrentPractice::class)->resolve();
        DB::transaction(function () use ($publicId, $actor) {
            $invitation = $this->scoped($actor->practice_id, $publicId, true);
            if ($invitation->role === 'owner') Gate::authorize('ownership');
            abort_unless($invitation->status === 'pending', 409);
            $invitation->update(['status' => 'revoked']);
            app(AuditLogger::class)->record('team.invitation_revoked', $invitation);
        });
    }

    /** Replace an invitation that was not accepted with a new token; the previous link stops working. */
    public function reissue(string $publicId): array
    {
        Gate::authorize('team');
        $actor = app(CurrentPractice::class)->resolve();
        $invitation = $this->scoped($actor->practice_id, $publicId);
        abort_if($invitation->status === 'accepted', 409);

        return $this->create($invitation->only(['name', 'email', 'role', 'profession', 'registration_number', 'locale']));
    }

    /** Valid pending invitation for a raw token, or 404. Existing accounts are refused with 409. */
    public function find(string $token, bool $lock = false): StaffInvitation
    {
        abort_unless(preg_match('/\A[a-f0-9]{64}\z/', $token), 404);
        $query = StaffInvitation::where('token_hash', hash('sha256', $token));
        if ($lock) $query->lockForUpdate();
        $invitation = $query->first();
        abort_unless($invitation && hash_equals($invitation->token_hash, hash('sha256', $token))
            && $invitation->status === 'pending' && $invitation->expires_at->isFuture()
            && $invitation->practice?->status === 'active' && $this->inviterAuthorised($invitation), 404);
        abort_if(User::where('email', $invitation->email)->exists(), 409, __('team.email_exists_activation'));

        return $invitation;
    }

    public function accept(string $token, string $password): User
    {
        try {
            return DB::transaction(function () use ($token, $password) {
                // Lock order matches creation: practice, then invitation.
                Practice::whereKey($this->find($token)->practice_id)->lockForUpdate()->firstOrFail();
                $invitation = $this->find($token, true);
                $user = User::create(['name' => $invitation->name, 'email' => $invitation->email, 'password' => $password, 'locale' => $invitation->locale]);
                // Possession of the single-use emailed link proves the mailbox, as for patient activation.
                $user->forceFill(['email_verified_at' => now()])->save();
                $membership = new PracticeMembership(['role' => $invitation->role, 'status' => 'active', 'joined_at' => now()]);
                $membership->practice_id = $invitation->practice_id;
                $membership->user_id = $user->id;
                $membership->save();
                if ($invitation->role === 'practitioner' || $invitation->profession) {
                    $profile = new Practitioner(['display_name' => $user->name, 'profession' => $invitation->profession, 'registration_number' => $invitation->registration_number, 'locale' => $user->locale, 'status' => 'active']);
                    $profile->practice_id = $invitation->practice_id;
                    $profile->user_id = $user->id;
                    $profile->save();
                }
                $invitation->update(['status' => 'accepted', 'accepted_at' => now(), 'accepted_user_id' => $user->id]);
                app(AuditLogger::class)->record('team.invitation_accepted', $invitation, actor: $user);

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['password' => __('team.email_exists_activation')]);
        }
    }

    private function scoped(int $practiceId, string $publicId, bool $lock = false): StaffInvitation
    {
        abort_unless(Str::isUuid($publicId), 404);
        $query = StaffInvitation::where('practice_id', $practiceId)->where('public_id', $publicId);
        if ($lock) $query->lockForUpdate();

        return $query->firstOrFail();
    }

    /** The inviter must still be an active member allowed to grant this role. */
    private function inviterAuthorised(StaffInvitation $invitation): bool
    {
        $membership = PracticeMembership::where('practice_id', $invitation->practice_id)->where('user_id', $invitation->invited_by_user_id)
            ->where('status', 'active')->whereHas('user', fn ($q) => $q->where('status', 'active'))->first();
        $abilities = $membership ? config('permissions.'.$membership->role, []) : [];

        return in_array('team', $abilities, true) && ($invitation->role !== 'owner' || in_array('ownership', $abilities, true));
    }
}
