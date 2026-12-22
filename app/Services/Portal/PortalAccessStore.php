<?php

namespace App\Services\Portal;

use App\Models\Patient;
use App\Models\PatientPortalInvitation;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use App\Services\Security\SafeLog as Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PortalAccessStore
{
    public function invite(Patient $patient, string $email, string $locale): string
    {
        Gate::authorize('managePortal', $patient);
        return DB::transaction(function () use ($patient, $email, $locale) {
            $patient = Patient::whereKey($patient->id)->lockForUpdate()->firstOrFail();
            $email = Str::lower(trim($email));
            abort_if($patient->portal_status === 'closed', 409, __('privacy.closed_boundary'));
            if ($patient->user_id || $patient->archived_at || User::where('email', $email)->exists()) {
                throw ValidationException::withMessages(['email' => __('portal.email_conflict')]);
            }
            $token = bin2hex(random_bytes(32));
            // Delivery must be available before any access state changes are committed.
            $url = app(PatientInvitationSender::class)->developmentLink($token, $locale);
            $patient->portalInvitations()->where('status', 'pending')->where('expires_at', '<=', now())->get()->each(fn ($row) => $row->update(['status' => 'expired']));
            $patient->portalInvitations()->where('status', 'pending')->get()->each(fn ($row) => $row->update(['status' => 'revoked']));
            $invitation = PatientPortalInvitation::create([
                'practice_id' => $patient->practice_id, 'patient_id' => $patient->id,
                'email' => $email, 'token_hash' => hash('sha256', $token), 'status' => 'pending',
                'expires_at' => now()->addHours(config('patient-portal.invitation_hours')),
                'created_by_user_id' => auth()->id(),
            ]);
            $patient->forceFill(['portal_status' => 'invited'])->save();
            Log::info('Patient invitation created', ['invitation_id' => $invitation->id, 'patient_id' => $patient->id, 'user_id' => auth()->id()]);
            return $url;
        });
    }

    public function change(Patient $patient, string $action): void
    {
        Gate::authorize('managePortal', $patient);
        DB::transaction(function () use ($patient, $action) {
            $patient = Patient::whereKey($patient->id)->lockForUpdate()->firstOrFail();
            if ($action === 'revoke') {
                abort_if($patient->user_id, 409);
                $patient->portalInvitations()->where('status', 'pending')->get()->each(fn ($row) => $row->update(['status' => 'revoked']));
                $status = 'disabled';
            } else {
                abort_if($patient->portal_status === 'closed', 409, __('privacy.closed_boundary'));
                abort_unless($patient->user_id && ! $patient->archived_at, 409);
                $status = $action === 'suspend' ? 'suspended' : 'active';
            }
            $patient->forceFill(['portal_status' => $status])->save();
            Log::info('Patient portal '.$action, ['patient_id' => $patient->id, 'user_id' => auth()->id()]);
        });
    }

    public function invitation(string $token, bool $lock = false): PatientPortalInvitation
    {
        abort_unless(preg_match('/\A[a-f0-9]{64}\z/', $token), 404);
        $query = PatientPortalInvitation::where('token_hash', hash('sha256', $token));
        if ($lock) { $query->lockForUpdate(); }
        $invitation = $query->firstOrFail();
        abort_unless(hash_equals($invitation->token_hash, hash('sha256', $token)) && $invitation->status === 'pending'
            && $invitation->expires_at->isFuture() && $invitation->practice->status === 'active', 404);
        $patient = $invitation->patient;
        abort_unless(! $patient->user_id && ! $patient->archived_at && $patient->portal_status === 'invited'
            && ! User::where('email', $invitation->email)->exists(), 404);
        return $invitation;
    }

    public function activate(string $token, string $password, string $locale): User
    {
        try {
            return DB::transaction(function () use ($token, $password, $locale) {
                // Lock the patient first, in the same order as invitation creation/revocation.
                $candidate = $this->invitation($token);
                $patient = Patient::whereKey($candidate->patient_id)->lockForUpdate()->firstOrFail();
                $invitation = $this->invitation($token, true);
                $user = User::create(['name' => $patient->full_name, 'email' => $invitation->email, 'password' => $password, 'locale' => $locale]);
                $user->forceFill(['email_verified_at'=>now()])->save();
                $patient->forceFill(['user_id' => $user->id, 'portal_status' => 'active'])->save();
                $invitation->update(['status' => 'accepted', 'accepted_at' => now()]);
                Log::info('Patient invitation accepted', ['invitation_id' => $invitation->id, 'patient_id' => $patient->id, 'user_id' => $user->id]);
                return $user;
            });
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['email' => __('portal.email_conflict')]);
        }
    }
}
