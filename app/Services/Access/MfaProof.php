<?php
namespace App\Services\Access;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
final class MfaProof
{
    // Caller holds the user row lock; recovery consumption and audit commit together.
    public function verify(User $user, string $code): bool
    {
        if (!app(AccountIdentity::class)->confirmed($user)) return false;
        if (preg_match('/^\d{6}$/D',$code) && app(TwoFactorAuthenticationProvider::class)->verify(Crypt::decrypt($user->two_factor_secret),$code)) return true;
        $codes=$user->recoveryCodes();
        foreach ($codes as $index=>$stored) {
            if (hash_equals($stored,$code)) {
                unset($codes[$index]);
                $user->forceFill(['two_factor_recovery_codes'=>Crypt::encrypt(json_encode(array_values($codes),JSON_THROW_ON_ERROR))])->save();
                app(\App\Services\Audit\AuditLogger::class)->record('security.mfa_recovery_used',$user,actor:$user);
                return true;
            }
        }
        return false;
    }
}
