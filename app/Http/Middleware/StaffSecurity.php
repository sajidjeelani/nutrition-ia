<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use App\Services\Access\AccountIdentity;
final class StaffSecurity {
    public function handle(Request $r, Closure $next) {
        $user=$r->user(); $identity=app(AccountIdentity::class); $locale=$r->route('locale')??config('localization.default');
        if ($user && ! $user->patient()->exists()) {
            $safe=$r->routeIs('identity.*','auth.logout');
            if (! $safe && config('mfa.verified_email_required') && ! $user->hasVerifiedEmail()) return redirect()->route('identity.verify.notice',['locale'=>$locale]);
            // A "remember me" session restore on a trusted browser counts as second-factor proof.
            if ($identity->confirmed($user) && ! hash_equals($identity->stamp($user),(string)$r->session()->get('security.mfa_stamp',''))
                && app(\App\Services\Access\TrustedDevices::class)->trusts($r,$user)) {
                $identity->prove($r,$user);
            }
            if (! $safe && (($identity->confirmed($user) && (!hash_equals($identity->stamp($user),(string)$r->session()->get('security.mfa_stamp','')) || !$user->two_factor_recovery_acknowledged_at)) || (config('mfa.staff_required') && !$identity->confirmed($user)))) {
                return redirect()->route('identity.mfa.show',['locale'=>$locale]);
            }
        }
        $response=$next($r);
        if ($r->routeIs('identity.*','patient.password.*')) $response->headers->set('Cache-Control','no-store, private');
        return $response;
    }
}
