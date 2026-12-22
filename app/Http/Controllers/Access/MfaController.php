<?php
namespace App\Http\Controllers\Access;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Access\{AccountIdentity,AccountMail,MfaProof,TrustedDevices};
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,Crypt,DB,Hash};
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\{RecoveryCode};
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
final class MfaController extends Controller
{
    private function identity(Request $r): User { abort_unless(app(AccountIdentity::class)->eligible($r->user(),false),403); return $r->user(); }
    private function failure(): never { throw ValidationException::withMessages(['code'=>__('identity.invalid')]); }
    private function confirmedPassword(Request $r): void { abort_unless(app(AccountIdentity::class)->passwordConfirmed($r),403,__('identity.confirm_first')); }
    public function show(Request $r) {
        $user=$this->identity($r); $identity=app(AccountIdentity::class);
        $mode=!$identity->passwordConfirmed($r)?'password':($identity->confirmed($user)?'manage':'setup');
        if ($identity->confirmed($user) && !hash_equals($identity->stamp($user),(string)$r->session()->get('security.mfa_stamp',''))) $mode='stepup';
        $trustedDevices=app(TrustedDevices::class)->count($user);
        return view('identity.mfa',compact('user','mode','trustedDevices'));
    }
    public function password(Request $r,string $locale) {
        $user=$this->identity($r); $r->validate(['current_password'=>'required|string|max:256']);
        if (!Hash::check($r->input('current_password'),$user->password)) $this->failure();
        $r->session()->put(['auth.password_confirmed_at'=>time(),'security.password_stamp'=>app(AccountIdentity::class)->stamp($user)]);
        return redirect()->route('identity.mfa.show',compact('locale'));
    }
    public function begin(Request $r,string $locale) {
        $user=$this->identity($r); $this->confirmedPassword($r);
        DB::transaction(function()use($user){
            $user=User::lockForUpdate()->findOrFail($user->id); abort_if(app(AccountIdentity::class)->confirmed($user),409);
            $user->forceFill(['two_factor_secret'=>Crypt::encrypt(app(TwoFactorAuthenticationProvider::class)->generateSecretKey()),'two_factor_recovery_codes'=>null])->save();
            app(AuditLogger::class)->record('security.mfa_enrollment_started',$user,actor:$user);
        });
        $user->refresh(); $r->session()->put('security.password_stamp',app(AccountIdentity::class)->stamp($user));
        return redirect()->route('identity.mfa.show',compact('locale'));
    }
    public function confirm(Request $r) {
        $user=$this->identity($r); $this->confirmedPassword($r); $r->validate(['code'=>'required|string|max:32']);
        $codes=DB::transaction(function()use($r,$user){
            $user=User::lockForUpdate()->findOrFail($user->id); abort_if(app(AccountIdentity::class)->confirmed($user),409);
            if (!$user->two_factor_secret || !app(TwoFactorAuthenticationProvider::class)->verify(Crypt::decrypt($user->two_factor_secret),$r->input('code'))) $this->failure();
            $codes=$this->codes();
            $user->forceFill(['two_factor_confirmed_at'=>now(),'two_factor_recovery_codes'=>Crypt::encrypt(json_encode($codes)),'two_factor_recovery_acknowledged_at'=>null])->save();
            app(AuditLogger::class)->record('security.mfa_enabled',$user,actor:$user);
            DB::afterCommit(fn()=>app(AccountMail::class)->send($user,'mfa_enabled'));
            return $codes;
        });
        app(AccountIdentity::class)->prove($r,$user->refresh());
        return view('identity.codes',compact('codes'));
    }
    private function codes(): array { return array_map(fn()=>RecoveryCode::generate(),range(1,8)); }
    public function acknowledge(Request $r,string $locale) {
        $user=$this->identity($r); $r->validate(['acknowledged'=>'accepted']);
        abort_unless(app(AccountIdentity::class)->confirmed($user) && hash_equals(app(AccountIdentity::class)->stamp($user),(string)$r->session()->get('security.mfa_stamp','')),403);
        $user->forceFill(['two_factor_recovery_acknowledged_at'=>now()])->save();
        return redirect()->route('identity.mfa.show',compact('locale'));
    }
    public function change(Request $r,string $locale) {
        $user=$this->identity($r); $this->confirmedPassword($r);
        $r->validate(['code'=>'required|string|max:64','operation'=>'required|in:disable,regenerate']);
        $codes=DB::transaction(function()use($user,$r){
            $user=User::lockForUpdate()->findOrFail($user->id);
            if (!app(MfaProof::class)->verify($user,$r->input('code'))) $this->failure();
            $disable=$r->input('operation')==='disable'; $codes=$disable?[]:$this->codes();
            $user->forceFill($disable?['two_factor_secret'=>null,'two_factor_confirmed_at'=>null,'two_factor_recovery_codes'=>null,'two_factor_recovery_acknowledged_at'=>null]:['two_factor_recovery_codes'=>Crypt::encrypt(json_encode($codes)),'two_factor_recovery_acknowledged_at'=>null])->save();
            if ($disable) app(TrustedDevices::class)->revokeAll($user);
            app(AuditLogger::class)->record($disable?'security.mfa_disabled':'security.mfa_recovery_regenerated',$user,actor:$user);
            DB::afterCommit(fn()=>app(AccountMail::class)->send($user,$disable?'mfa_disabled':'recovery_regenerated'));
            return $codes;
        });
        app(AccountIdentity::class)->prove($r,$user->refresh());
        $r->session()->forget(['auth.password_confirmed_at','security.password_stamp']);
        return $codes?view('identity.codes',compact('codes')):redirect()->route('identity.mfa.show',compact('locale'));
    }
    public function challenge(Request $r) { abort_unless($r->session()->has('security.pending'),403); return view('identity.challenge'); }
    public function verify(Request $r,string $locale) {
        $r->validate(['code'=>'required|string|max:64']);
        $authenticated=(bool)$r->user(); $pending=$r->session()->get('security.pending',[]);
        $user=DB::transaction(function()use($r,$authenticated,$pending){
            $user=User::lockForUpdate()->find($authenticated?$r->user()->id:($pending['id']??0));
            if (!app(AccountIdentity::class)->eligible($user,false) || (!$authenticated && (($pending['expires']??0)<time() || !hash_equals(app(AccountIdentity::class)->stamp($user),$pending['stamp']??'')))) $this->failure();
            if (!app(MfaProof::class)->verify($user,$r->input('code'))) $this->failure();
            if (!$authenticated) app(AuditLogger::class)->record('authentication.login_success',$user,actor:$user);
            return $user;
        });
        if (!$authenticated) { Auth::login($user,(bool)($pending['remember']??false)); $r->session()->regenerate(); $r->session()->forget(['security.pending','current_practice_id']); $user->forceFill(['last_login_at'=>now()])->save(); }
        app(AccountIdentity::class)->prove($r,$user);
        if ($r->boolean('trust_device')) app(TrustedDevices::class)->trust($r,$user->refresh());
        return redirect()->route($user->two_factor_recovery_acknowledged_at?'access.home':'identity.mfa.show',compact('locale'));
    }
    public function revokeDevices(Request $r,string $locale) {
        $user=$this->identity($r);
        DB::transaction(function()use($user){
            app(TrustedDevices::class)->revokeAll($user);
            app(AuditLogger::class)->record('security.mfa_trusted_devices_revoked',$user,actor:$user);
        });
        return redirect()->route('identity.mfa.show',compact('locale'))->with('status',__('identity.devices_revoked'));
    }
}
