<?php
namespace App\Services\Access;
use App\Mail\AccountMessage;
use App\Models\User;
use Illuminate\Support\Facades\{Crypt, Mail, Storage};
use App\Services\Audit\AuditLogger;
class AccountMail
{
    public function issues(): array
    {
        $issues=[];
        if (!config('account-mail.enabled')) $issues[]='account_mail_disabled';
        if (config('account-mail.status')!=='approved' || !in_array(config('account-mail.provider'),['scaleway','brevo'],true)) $issues[]='mail_provider_unapproved';
        if (!config('account-mail.sender_verified') || !filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL) || str_ends_with((string)config('mail.from.address'),'.test')) $issues[]='mail_sender_unverified';
        foreach (['host','username','password'] as $field) if (!config('mail.mailers.smtp.'.$field)) $issues[]='smtp_'.$field.'_missing';
        if (config('mail.mailers.smtp.scheme')!=='smtps' || config('mail.mailers.smtp.url')) $issues[]='smtp_explicit_tls_required';
        if (config('mail.mailers.smtp.transport')!=='smtp') $issues[]='smtp_transport_required';
        if (!str_starts_with((string)config('app.url'),'https://')) $issues[]='mail_https_required';
        return $issues;
    }
    public function send(User $user, string $kind, ?string $link=null, ?string $locale=null): bool
    {
        if (!in_array($kind,['reset','verify','invitation','password_changed','mfa_enabled','mfa_disabled','recovery_regenerated'],true)) throw new \InvalidArgumentException('Unsupported account message');
        $locale=in_array($locale??$user->locale,['fr','en'],true)?($locale??$user->locale):'fr';
        $sent=$this->deliver($user->email,new AccountMessage($kind,$locale,$link));
        app(AuditLogger::class)->record($sent?'mail.security_notification_queued':'mail.security_notification_failed',$user,actor:$user,required:false);
        return $sent;
    }
    /** Staff invitation to an address that has no account yet. The caller audits the outcome. */
    public function sendInvitation(string $email, string $link, string $locale, string $practice, string $role): bool
    {
        $locale=in_array($locale,['fr','en'],true)?$locale:'fr';
        return $this->deliver($email,new AccountMessage('staff_invitation',$locale,$link,['practice'=>$practice,'role'=>trans('access.'.$role,[],$locale)]));
    }
    private function deliver(string $email, AccountMessage $message): bool
    {
        try {
            if (!app()->environment('local','testing') && $this->issues()) throw new \RuntimeException('Account mail unavailable');
            // Never use the configured log transport: security links are bearer credentials.
            $result=Mail::mailer(app()->environment('local','testing')?'array':'smtp')->to($email)->send($message);
            if ($result === null && !app()->environment('testing')) throw new \RuntimeException('Delivery was cancelled');
            if (app()->environment('local') && !Storage::disk('local')->put('account-mail/'.hash('sha256',$email).'.capture', Crypt::encryptString(json_encode(['html'=>$message->render(),'created_at'=>now()->toIso8601String()],JSON_THROW_ON_ERROR)))) throw new \RuntimeException('Local capture unavailable');
            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
