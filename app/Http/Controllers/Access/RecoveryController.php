<?php
namespace App\Http\Controllers\Access;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Access\{AccountIdentity,AccountLinks,AccountMail};
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Password};
use Illuminate\Support\Str;
use Illuminate\Validation\{Rules\Password as PasswordRule,ValidationException};
final class RecoveryController extends Controller
{
    private function patient(Request $r): bool { return $r->routeIs('patient.password.*'); }
    public function show(Request $r) { return view('identity.recovery',['reset'=>false,'patient'=>$this->patient($r)]); }
    public function form(Request $r,string $locale,string $token) { return view('identity.recovery',['reset'=>true,'patient'=>$this->patient($r),'token'=>$token]); }
    public function send(Request $r,string $locale) {
        $data=$r->validate(['email'=>'required|email|max:180']); $email=Str::lower(trim($data['email']));
        $patient=$this->patient($r); $user=User::where('email',$email)->first();
        if (app(AccountIdentity::class)->eligible($user,$patient)) {
            Password::broker()->sendResetLink(['email'=>$email],function(User $user,string $token)use($locale,$patient){
                $url=app(AccountLinks::class)->url($patient?'patient.password.reset':'identity.password.reset',['locale'=>$locale,'token'=>$token,'email'=>$user->email]);
                app(AccountMail::class)->send($user,'reset',$url,$locale);
            });
        }
        app(AuditLogger::class)->record('authentication.password_reset_requested',metadata:['email_hash'=>app(AuditLogger::class)->fingerprint('email:'.$email)],required:false);
        return back()->with('status',__('identity.requested'));
    }
    public function reset(Request $r,string $locale) {
        $patient=$this->patient($r);
        $data=$r->validate(['email'=>'required|email|max:180','token'=>'required|string|max:256','password'=>['required','string','confirmed','max:128',PasswordRule::min($patient ? config('security.patient_password_min') : 12)->mixedCase()->numbers()->symbols()]]);
        $data['email']=Str::lower(trim($data['email']));
        $status=DB::transaction(function()use($data,$patient){
            $user=User::where('email',$data['email'])->lockForUpdate()->first();
            if (!app(AccountIdentity::class)->eligible($user,$patient)) return Password::INVALID_TOKEN;
            return Password::broker()->reset($data,function(User $brokerUser,string $password)use($user){
                $user->forceFill(['password'=>$password,'remember_token'=>Str::random(60)])->save();
                app(AuditLogger::class)->record('authentication.password_reset_completed',$user,actor:$user);
                DB::afterCommit(fn()=>app(AccountMail::class)->send($user,'password_changed'));
            });
        });
        if ($status!==Password::PASSWORD_RESET) throw ValidationException::withMessages(['email'=>__('identity.reset_invalid')]);
        return redirect()->route($patient?'patient.login':'marketing.login',compact('locale'))->with('status',__('identity.reset_done'));
    }
}
