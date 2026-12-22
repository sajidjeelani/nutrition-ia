<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use App\Services\Access\StaffInvitations;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class StaffInvitationController extends Controller
{
    public function store(Request $r, string $locale, StaffInvitations $invitations)
    {
        $r->merge(['email' => mb_strtolower(trim((string) $r->input('email')))]);
        $data = $r->validate([
            'name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:180'],
            'role' => ['required', Rule::in(['owner', 'admin', 'practitioner'])],
            'profession' => ['nullable', 'required_if:role,practitioner', 'string', 'max:180'],
            'registration_number' => ['nullable', 'string', 'max:80'],
            'locale' => ['required', Rule::in(array_keys(config('localization.supported')))],
        ]);

        return $this->created($invitations->create($data), $locale);
    }

    public function revoke(string $locale, string $invitation, StaffInvitations $invitations)
    {
        $invitations->revoke($invitation);

        return redirect()->route('team.index', ['locale' => $locale])->with('access_status', __('team.revoked'));
    }

    public function reissue(string $locale, string $invitation, StaffInvitations $invitations)
    {
        return $this->created($invitations->reissue($invitation), $locale);
    }

    public function activation(string $locale, string $token, StaffInvitations $invitations)
    {
        try {
            $invitation = $invitations->find($token);
        } catch (HttpException $e) {
            return $this->unavailable($e);
        }

        return response()->view('access.activate', ['invitation' => $invitation, 'token' => $token])->header('Cache-Control', 'no-store, private');
    }

    public function accept(Request $r, string $locale, string $token, StaffInvitations $invitations)
    {
        $data = $r->validate(['password' => ['required', 'string', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols(), 'max:128']]);
        try {
            $user = $invitations->accept($token, $data['password']);
        } catch (HttpException $e) {
            return $this->unavailable($e);
        }
        // A fresh staff session; MFA has not been proven, so StaffSecurity keeps clinical routes closed.
        Auth::login($user);
        $r->session()->regenerate();
        $r->session()->forget(['current_practice_id', 'url.intended', 'password_hash_web', 'security.mfa_stamp', 'security.pending']);
        $user->forceFill(['last_login_at' => now()])->save();
        app(AuditLogger::class)->record('authentication.login_success');

        return redirect()->route('identity.mfa.show', ['locale' => $locale])->with('status', __('team.activated'));
    }

    /** Development mode shows the link once in the response body; it is never flashed into the session. */
    private function created(array $result, string $locale)
    {
        if ($result['link']) {
            return response()->view('access.team', app(TeamController::class)->data() + ['invitationUrl' => $result['link']])
                ->header('Cache-Control', 'no-store, private');
        }

        return redirect()->route('team.index', ['locale' => $locale])->with('access_status', __('team.sent', ['hours' => config('team.invitation_hours')]));
    }

    private function unavailable(HttpException $e)
    {
        $status = in_array($e->getStatusCode(), [404, 409], true) ? $e->getStatusCode() : throw $e;

        return response()->view('access.activate', ['message' => __($status === 409 ? 'team.email_exists_activation' : 'team.invalid')], $status)
            ->header('Cache-Control', 'no-store, private');
    }
}
