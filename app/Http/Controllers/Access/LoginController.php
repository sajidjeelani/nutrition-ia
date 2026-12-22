<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use App\Services\Access\CurrentPractice;
use App\Services\Access\PracticePermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\Security\SafeLog as Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class LoginController extends Controller
{
    public function show()
    {
        return view('pages.login');
    }

    public function login(Request $r, string $locale)
    {
        $data = $r->validate(['email' => ['required', 'email', 'max:180'], 'password' => ['required', 'string', 'max:256'], 'remember' => ['sometimes', 'boolean']]);
        $email = Str::lower(trim($data['email']));
        if (! app()->environment('local','testing') && str_ends_with($email, '@example.test')) throw ValidationException::withMessages(['email'=>__('access.credentials')]);
        $key = 'login:'.hash('sha256', $email.'|'.$r->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('access.throttled', ['seconds' => RateLimiter::availableIn($key)])]);
        }
        RateLimiter::hit($key, 60);
        $user = \App\Models\User::where('email',$email)->first();
        $passwordValid=\Illuminate\Support\Facades\Hash::check($data['password'],$user?->password ?? '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
        if (!$passwordValid || !app(\App\Services\Access\AccountIdentity::class)->eligible($user,false)) {
            app(\App\Services\Audit\AuditLogger::class)->record('authentication.login_failed', metadata:['email_hash'=>app(\App\Services\Audit\AuditLogger::class)->fingerprint('email:'.$email)], required:false);
            throw ValidationException::withMessages(['email'=>__('access.credentials')]);
        }
        $trusted = app(\App\Services\Access\AccountIdentity::class)->confirmed($user) && app(\App\Services\Access\TrustedDevices::class)->trusts($r, $user);
        if (app(\App\Services\Access\AccountIdentity::class)->confirmed($user) && ! $trusted) {
            $r->session()->regenerate();
            $r->session()->put('security.pending',['id'=>$user->id,'stamp'=>app(\App\Services\Access\AccountIdentity::class)->stamp($user),'remember'=>$r->boolean('remember'),'expires'=>time()+config('mfa.pending_seconds')]);
            RateLimiter::clear($key);
            return redirect()->route('identity.challenge.show',['locale'=>$locale]);
        }
        Auth::login($user,$r->boolean('remember'));
        RateLimiter::clear($key);
        $r->session()->regenerate();
        $r->session()->forget('current_practice_id');
        $r->user()->forceFill(['last_login_at' => now()])->save();
        if ($trusted) {
            // This browser already passed the second factor within the trust window.
            app(\App\Services\Access\AccountIdentity::class)->prove($r, $user);
            app(\App\Services\Audit\AuditLogger::class)->record('security.mfa_trusted_device_used', $user, actor: $user);
        }
        app(\App\Services\Audit\AuditLogger::class)->record('authentication.login_success');
        $intended = $r->session()->pull('url.intended');
        $path = is_string($intended) ? parse_url($intended) : false;
        $valid = $path && (! isset($path['host']) || ($path['host'] === $r->getHost() && ($path['port'] ?? null) === $r->getPort())) && ! isset($path['user']) && isset($path['path']) && preg_match('#^/(fr|en)/(nutritionist|practice|account)(/|$)#', $path['path']);

        return redirect($valid ? $intended : route('access.home', ['locale' => $locale]));
    }

    public function home(string $locale)
    {
        $context = app(CurrentPractice::class);
        $members = $context->memberships();
        abort_if($members->isEmpty(), 403, __('access.no_practice'));
        if (! $context->selected()) {
            return redirect()->route('practice.choose', ['locale' => $locale]);
        }

return redirect()->route(app(PracticePermissions::class)->allows('clinical') ? 'clinical.patients.index' : 'account.show', ['locale' => $locale]);
    }

    public function logout(Request $r, string $locale)
    {
        app(\App\Services\Audit\AuditLogger::class)->record('authentication.logout', required: false);
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('marketing.login',['locale' => $locale]);
    }
}
