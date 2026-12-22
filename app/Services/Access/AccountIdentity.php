<?php
namespace App\Services\Access;
use App\Models\User;
final class AccountIdentity {
    public function eligible(?User $user, bool $patient): bool {
        if (! $user || $user->status !== 'active') return false;
        if ($patient) return ! $user->memberships()->exists() && $user->patient()->where('portal_status','active')->whereNull('archived_at')->whereHas('practice',fn($q)=>$q->where('status','active'))->exists();
        return ! $user->patient()->exists() && $user->memberships()->where('status','active')->whereIn('role',['owner','admin','practitioner'])->whereHas('practice',fn($q)=>$q->where('status','active'))->exists();
    }
    public function stamp(User $user): string {
        return hash('sha256', $user->password.'|'.$user->two_factor_secret.'|'.$user->two_factor_recovery_codes.'|'.$user->email);
    }
    public function confirmed(User $user): bool { return (bool) ($user->two_factor_secret && $user->two_factor_confirmed_at); }
    public function passwordConfirmed(\Illuminate\Http\Request $r): bool {
        return (int)$r->session()->get('auth.password_confirmed_at',0) > time()-config('mfa.password_seconds')
            && hash_equals($this->stamp($r->user()), (string)$r->session()->get('security.password_stamp',''));
    }
    public function prove(\Illuminate\Http\Request $r, User $user): void { $r->session()->put('security.mfa_stamp',$this->stamp($user)); }
}
