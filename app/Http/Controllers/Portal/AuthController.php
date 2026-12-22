<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Portal\CurrentPatient;
use App\Services\Portal\PortalAccessStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Services\Security\SafeLog as Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

final class AuthController extends Controller
{
    public function show() { return response()->view('portal.login')->header('Cache-Control', 'no-store, private'); }

    public function login(Request $r, string $locale)
    {
        $data = $r->validate(['email' => ['required', 'email', 'max:180'], 'password' => ['required', 'string', 'max:256']]);
        $email = Str::lower(trim($data['email']));
        if (! app()->environment('local','testing') && str_ends_with($email, '@example.test')) throw ValidationException::withMessages(['email'=>__('access.credentials')]);
        $key = 'patient-login:'.hash('sha256', $email.'|'.$r->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('access.throttled', ['seconds' => RateLimiter::availableIn($key)])]);
        }
        RateLimiter::hit($key, 60);
        $user = User::where('email', $email)->where('status', 'active')->first();
        $valid = $user && Hash::check($data['password'], $user->password) && ! $user->memberships()->exists()
            && $user->patient()->where('portal_status', 'active')->whereNull('archived_at')
                ->whereHas('practice', fn ($q) => $q->where('status', 'active'))->exists();
        if (! $valid) {
            // Equalize the missing-identity password hashing path.
            if (! $user) { Hash::check($data['password'], '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.'); }
            app(\App\Services\Audit\AuditLogger::class)->record('authentication.login_failed', metadata: ['email_hash' => app(\App\Services\Audit\AuditLogger::class)->fingerprint('email:'.$email)], required: false);
            throw ValidationException::withMessages(['email' => __('access.credentials')]);
        }
        Auth::login($user);
        RateLimiter::clear($key);
        $this->session($r);
        $user->forceFill(['last_login_at' => now()])->save();
        app(\App\Services\Audit\AuditLogger::class)->record('authentication.login_success');
        return redirect()->route('patient.home', ['locale' => $locale]);
    }

    public function activation(string $locale, string $token, PortalAccessStore $store)
    {
        $invitation = $store->invitation($token);
        return response()->view('portal.activate', ['email' => $invitation->email, 'token' => $token])
            ->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
    }

    public function activate(Request $r, string $locale, string $token, PortalAccessStore $store)
    {
        $data = $r->validate(['password' => ['required', 'string', 'confirmed', Password::min(config('security.patient_password_min'))->mixedCase()->numbers()->symbols(), 'max:128']]);
        $user = $store->activate($token, $data['password'], $locale);
        // Activation establishes a fresh patient session; it never adopts a staff session.
        Auth::login($user);
        $this->session($r);
        return redirect()->route('patient.home', ['locale' => $locale]);
    }

    private function session(Request $r): void
    {
        $r->session()->regenerate();
        $r->session()->forget(['current_practice_id', 'url.intended', 'password_hash_web']);
    }

    public function logout(Request $r, string $locale)
    {
        app(\App\Services\Audit\AuditLogger::class)->record('authentication.logout', required: false);
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('patient.login', ['locale' => $locale]);
    }
}
