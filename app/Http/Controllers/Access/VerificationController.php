<?php
namespace App\Http\Controllers\Access;
use App\Http\Controllers\Controller;
use App\Services\Access\{AccountIdentity,AccountLinks,AccountMail};
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
final class VerificationController extends Controller
{
    private function user(Request $r) { abort_unless(app(AccountIdentity::class)->eligible($r->user(),false),403); return $r->user(); }
    public function notice(Request $r) { $user=$this->user($r); return view('identity.verification',compact('user')); }
    public function send(Request $r) {
        $user=$this->user($r);
        if (!$user->hasVerifiedEmail()) {
            $url=app(AccountLinks::class)->url('identity.verify.fulfill',['locale'=>app()->getLocale(),'id'=>$user->id,'hash'=>sha1($user->getEmailForVerification())],true);
            if (app(AccountMail::class)->send($user,'verify',$url,app()->getLocale())) app(AuditLogger::class)->record('account.email_verification_sent',$user,actor:$user);
        }
        return back()->with('status',__('identity.requested'));
    }
    public function fulfill(Request $r,string $locale,string $id,string $hash) {
        $user=$this->user($r);
        abort_unless($r->hasValidSignature() && hash_equals((string)$user->id,$id) && hash_equals(sha1($user->getEmailForVerification()),$hash),403);
        DB::transaction(function()use($user){
            if (!$user->hasVerifiedEmail()) { $user->markEmailAsVerified(); app(AuditLogger::class)->record('account.email_verified',$user,actor:$user); }
        });
        return redirect()->route('access.home',compact('locale'));
    }
}
