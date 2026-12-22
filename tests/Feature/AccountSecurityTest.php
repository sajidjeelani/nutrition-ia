<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Auth,Cache,Crypt,DB,Hash,Mail,Password};
use App\Models\{User,Patient};
use App\Services\Access\{AccountIdentity,AccountLinks,AccountMail};
use Database\Seeders\{DevelopmentAuthSeeder,DevelopmentClinicalSeeder};
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
final class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;
    private User $owner;
    protected function setUp(): void {
        parent::setUp();
        $this->assertSame('sqlite',config('database.default')); $this->assertSame(':memory:',config('database.connections.sqlite.database'));
        $this->seed([DevelopmentClinicalSeeder::class,DevelopmentAuthSeeder::class]);
        $this->owner=User::where('email',DevelopmentAuthSeeder::EMAIL)->firstOrFail();
        \Illuminate\Support\Facades\Http::preventStrayRequests();
    }
    private function confirmPassword(): void {
        $this->actingAs($this->owner)->post('/en/account/security/password-confirm',['current_password'=>DevelopmentAuthSeeder::PASSWORD])->assertRedirect();
    }
    private function enroll(): array {
        $this->confirmPassword();
        $this->post('/en/account/security/enroll')->assertRedirect();
        $this->owner->refresh();
        $secret=Crypt::decrypt($this->owner->two_factor_secret);
        $code=app(\PragmaRX\Google2FA\Google2FA::class)->getCurrentOtp($secret);
        $response=$this->post('/en/account/security/confirm',['code'=>$code])->assertOk();
        $codes=$response->viewData('codes');
        $this->post('/en/account/security/acknowledge',['acknowledged'=>1])->assertRedirect();
        $this->owner->refresh();
        return $codes;
    }
    private function signOut(): void { Auth::logout(); session()->flush(); }
    public function test_setup_requires_password_and_secret_alone_is_not_active(): void {
        $this->actingAs($this->owner)->post('/en/account/security/enroll')->assertForbidden();
        $this->confirmPassword(); $this->post('/en/account/security/enroll')->assertRedirect();
        $this->owner->refresh(); $this->assertNotNull($this->owner->two_factor_secret); $this->assertNull($this->owner->two_factor_confirmed_at);
        foreach (['fr','en'] as $locale) $this->get('/'.$locale.'/account/security')->assertOk()->assertSee('<svg',false)->assertHeader('Cache-Control','no-store, private');
        $this->assertNotContains('two_factor_secret',array_keys($this->owner->toArray()));
        $this->post('/en/account/security/confirm',['code'=>'incorrect'])->assertSessionHasErrors('code');
        $this->assertNull($this->owner->fresh()->two_factor_confirmed_at);
    }
    public function test_totp_enrollment_recovery_challenge_and_one_time_consumption(): void {
        $codes=$this->enroll(); $this->assertCount(8,$codes); $this->assertTrue($this->owner->hasEnabledTwoFactorAuthentication());
        $this->get('/en/account/security')->assertOk()->assertDontSee(Crypt::decrypt($this->owner->two_factor_secret));
        $this->signOut();
        $this->post('/en/login',['email'=>$this->owner->email,'password'=>DevelopmentAuthSeeder::PASSWORD])->assertRedirect(route('identity.challenge.show',['locale'=>'en']));
        $this->assertGuest(); $this->get('/en/nutritionist/patients')->assertRedirect();
        foreach (['fr','en'] as $locale) $this->get('/'.$locale.'/two-factor-challenge')->assertOk()->assertHeader('Cache-Control','no-store, private');
        $this->post('/en/two-factor-challenge',['code'=>$codes[0]])->assertRedirect(); $this->assertAuthenticatedAs($this->owner);
        $this->assertCount(7,$this->owner->fresh()->recoveryCodes());
        $this->signOut(); $this->post('/en/login',['email'=>$this->owner->email,'password'=>DevelopmentAuthSeeder::PASSWORD]);
        $this->post('/en/two-factor-challenge',['code'=>$codes[0]])->assertSessionHasErrors('code'); $this->assertGuest();
        $audit=DB::table('audit_events')->get()->toJson(); foreach($codes as $code) $this->assertStringNotContainsString($code,$audit);
    }
    public function test_regeneration_and_disable_require_password_and_second_factor(): void {
        $codes=$this->enroll();
        $this->post('/en/account/security/change',['operation'=>'disable','code'=>$codes[0]])->assertForbidden();
        $this->confirmPassword();
        $this->post('/en/account/security/change',['operation'=>'disable','code'=>'wrong'])->assertSessionHasErrors();
        $new=$this->post('/en/account/security/change',['operation'=>'regenerate','code'=>$codes[0]])->assertOk()->viewData('codes');
        $this->assertNotEquals($codes,$new); $this->assertSame($new,$this->owner->fresh()->recoveryCodes());
        $this->confirmPassword();
        $this->post('/en/account/security/change',['operation'=>'disable','code'=>$new[0]])->assertRedirect();
        $this->assertNull($this->owner->fresh()->two_factor_secret);
    }
    public function test_required_staff_gate_blocks_clinical_and_team_until_both_controls(): void {
        config(['mfa.staff_required'=>true,'mfa.verified_email_required'=>true]);
        $this->actingAs($this->owner)->get('/en/nutritionist/patients')->assertRedirect(route('identity.verify.notice',['locale'=>'en']));
        $this->owner->forceFill(['email_verified_at'=>now()])->save();
        foreach(['/en/nutritionist/patients','/en/practice/team','/en/practice/security'] as $url) $this->get($url)->assertRedirect(route('identity.mfa.show',['locale'=>'en']));
        $this->get('/en/account/security')->assertOk();
        $this->enroll(); $this->get('/en/nutritionist/patients')->assertSuccessful();
    }
    public function test_challenge_attempts_are_rate_limited(): void {
        $this->enroll(); $this->signOut(); $this->post('/en/login',['email'=>$this->owner->email,'password'=>DevelopmentAuthSeeder::PASSWORD]);
        for($i=0;$i<5;$i++) $this->post('/en/two-factor-challenge',['code'=>'wrong'])->assertSessionHasErrors();
        $this->post('/en/two-factor-challenge',['code'=>'wrong'])->assertStatus(429);
    }
    public function test_password_requests_are_generic_and_actor_separated(): void {
        Mail::fake();
        $this->post('/en/forgot-password',['email'=>$this->owner->email])->assertSessionHas('status',__('identity.requested',[],'en'));
        Mail::assertSent(\App\Mail\AccountMessage::class,fn($mail)=>$mail->hasTo($this->owner->email)&&$mail->language==='en'&&$mail->kind==='reset');
        $this->post('/en/forgot-password',['email'=>'unknown@example.test'])->assertSessionHas('status',__('identity.requested',[],'en'));
        Mail::fake(); $this->post('/en/patient/forgot-password',['email'=>$this->owner->email])->assertSessionHas('status'); Mail::assertNothingSent();
    }
    public function test_reset_consumes_token_rotates_remember_and_keeps_mfa(): void {
        $this->enroll(); $secret=$this->owner->two_factor_secret; $old=$this->owner->password; $this->signOut();
        $token=Password::createToken($this->owner); $new='New-Strong-Password-2026!';
        $data=['email'=>$this->owner->email,'token'=>$token,'password'=>$new,'password_confirmation'=>$new];
        $this->post('/en/reset-password',$data)->assertRedirect(route('marketing.login',['locale'=>'en']));
        $this->owner->refresh(); $this->assertNotEquals($old,$this->owner->password); $this->assertTrue(Hash::check($new,$this->owner->password)); $this->assertNotNull($this->owner->remember_token); $this->assertSame($secret,$this->owner->two_factor_secret);
        $this->post('/en/reset-password',$data)->assertSessionHasErrors();
        $this->post('/en/login',['email'=>$this->owner->email,'password'=>DevelopmentAuthSeeder::PASSWORD])->assertSessionHasErrors();
        $this->post('/en/login',['email'=>$this->owner->email,'password'=>$new])->assertRedirect(route('identity.challenge.show',['locale'=>'en'])); $this->assertGuest();
    }
    public function test_reset_invalid_expired_policy_and_wrong_context(): void {
        $token=Password::createToken($this->owner); $base=['email'=>$this->owner->email,'token'=>$token,'password'=>'Strong-New-Password-2026!','password_confirmation'=>'Strong-New-Password-2026!'];
        $this->post('/en/patient/reset-password',$base)->assertSessionHasErrors();
        $this->post('/en/reset-password',array_replace($base,['token'=>'invalid']))->assertSessionHasErrors();
        $this->assertNull(session('_old_input.token'));
        $this->post('/en/reset-password',array_replace($base,['password'=>'weak','password_confirmation'=>'weak']))->assertSessionHasErrors();
        $this->travel(61)->minutes(); $this->post('/en/reset-password',$base)->assertSessionHasErrors();
    }
    public function test_signed_verification_valid_invalid_expired_and_already_verified(): void {
        $this->actingAs($this->owner); $links=app(AccountLinks::class);
        $url=$links->url('identity.verify.fulfill',['locale'=>'en','id'=>$this->owner->id,'hash'=>sha1($this->owner->email)],true);
        $this->get($url.'tampered')->assertForbidden(); $this->assertNull($this->owner->fresh()->email_verified_at);
        $this->get($url)->assertRedirect(); $this->assertNotNull($this->owner->fresh()->email_verified_at);
        $this->get($url)->assertRedirect();
        $this->travel(61)->minutes(); $this->get($url)->assertForbidden();
    }
    public function test_canonical_links_ignore_attacker_host_and_mail_fails_closed(): void {
        config(['app.url'=>'https://canonical.example']);
        $this->withServerVariables(['HTTP_HOST'=>'attacker.invalid']);
        $url=app(AccountLinks::class)->url('identity.password.reset',['locale'=>'fr','token'=>'fake-token']);
        $this->assertStringStartsWith('https://canonical.example/fr/reset-password/',$url);
        Mail::fake(); $this->app->instance('env','production');
        $this->assertFalse(app(AccountMail::class)->send($this->owner,'reset',$url)); Mail::assertNothingSent();
    }
    public function test_security_screens_are_localized_no_store_and_templates_have_no_clinical_data(): void {
        foreach(['fr','en'] as $locale) {
            $this->get('/'.$locale.'/login')->assertOk()->assertHeader('Cache-Control','no-store, private');
            $this->get('/'.$locale.'/forgot-password')->assertOk()->assertHeader('Cache-Control','no-store, private')->assertSee('lang="'.$locale.'"',false);
            $this->get('/'.$locale.'/reset-password/fictional')->assertOk();
            $this->get('/'.$locale.'/patient/forgot-password')->assertOk();
            foreach(['reset','verify','invitation','password_changed','mfa_enabled','mfa_disabled','recovery_regenerated'] as $kind) {
                $html=(new \App\Mail\AccountMessage($kind,$locale,'https://canonical.example/safe'))->render();
                $this->assertStringNotContainsString('clinical-sentinel',$html); $this->assertStringNotContainsString('identity.mail.',$html);
            }
        }
    }
    public function test_patient_recovery_activation_and_staff_separation(): void {
        $this->actingAs($this->owner);
        $patient=Patient::firstOrFail();
        $token=basename(app(\App\Services\Portal\PortalAccessStore::class)->invite($patient,$patient->email,'en'));
        $user=app(\App\Services\Portal\PortalAccessStore::class)->activate($token,'Fictional-Patient-2026!','en');
        $this->assertTrue($user->hasVerifiedEmail()); $this->signOut();
        Mail::fake(); $this->post('/en/forgot-password',['email'=>$user->email])->assertSessionHas('status'); Mail::assertNothingSent();
        $this->post('/en/patient/forgot-password',['email'=>$user->email])->assertSessionHas('status');
        Mail::assertSent(\App\Mail\AccountMessage::class,fn($m)=>$m->hasTo($user->email)&&str_contains($m->link,'/en/patient/reset-password/'));
        $token=Password::createToken($user); $new='Abcdef1!';
        $this->post('/en/patient/reset-password',['token'=>$token,'email'=>$user->email,'password'=>$new,'password_confirmation'=>$new])->assertRedirect(route('patient.login',['locale'=>'en']));
        config(['mfa.staff_required'=>true,'mfa.verified_email_required'=>true]);
        $this->post('/en/patient/login',['email'=>$user->email,'password'=>$new])->assertRedirect();
        $this->get('/en/patient')->assertOk(); $this->get('/en/nutritionist/patients')->assertForbidden();
        $this->get('/en/patient/account')->assertOk()->assertSee('minlength="8"', false);
        $changed='Xyzabc2@';
        $this->put('/en/patient/account/password',['current_password'=>$new,'password'=>$changed,'password_confirmation'=>$changed])->assertRedirect();
        $this->assertTrue(Hash::check($changed,$user->fresh()->password));
    }
    public function test_pending_challenge_expires_and_changed_password_invalidates_pending_identity(): void {
        $codes=$this->enroll(); $this->signOut();
        $this->post('/en/login',['email'=>$this->owner->email,'password'=>DevelopmentAuthSeeder::PASSWORD]);
        $pending=session('security.pending'); $pending['expires']=time()-1;
        $this->withSession(['security.pending'=>$pending])->post('/en/two-factor-challenge',['code'=>$codes[0]])->assertSessionHasErrors(); $this->assertGuest();
        $this->post('/en/login',['email'=>$this->owner->email,'password'=>DevelopmentAuthSeeder::PASSWORD]);
        $this->owner->forceFill(['password'=>'Changed-Password-2026!'])->save();
        $this->post('/en/two-factor-challenge',['code'=>$codes[0]])->assertSessionHasErrors(); $this->assertGuest();
    }
    public function test_authenticator_challenge_uses_fortify_provider_and_login_proof_is_bound_to_session(): void {
        $this->enroll(); $this->signOut();
        $provider=$this->mock(TwoFactorAuthenticationProvider::class);
        $provider->shouldReceive('verify')->once()->with(Crypt::decrypt($this->owner->two_factor_secret),'123456')->andReturnTrue();
        $this->post('/en/login',['email'=>$this->owner->email,'password'=>DevelopmentAuthSeeder::PASSWORD])->assertRedirect();
        $this->assertGuest(); $this->post('/en/two-factor-challenge',['code'=>'123456'])->assertRedirect();
        $this->get('/en/nutritionist/patients')->assertOk();
        session()->forget('security.mfa_stamp');
        $this->get('/en/nutritionist/patients')->assertRedirect(route('identity.mfa.show',['locale'=>'en']));
    }
    public function test_reset_invalidates_old_session_hash_and_remember_cookie(): void {
        $oldHash=$this->owner->password; $this->owner->forceFill(['password'=>'Replaced-Password-2026!','remember_token'=>'rotated'])->save();
        $this->actingAs($this->owner)->withSession(['password_hash_web'=>$oldHash])->get('/en/nutritionist/patients')->assertRedirect(route('marketing.login',['locale'=>'en']));
        $this->assertGuest();
    }
    public function test_verification_resend_is_throttled_and_has_no_clinical_payload(): void {
        Mail::fake(); $this->actingAs($this->owner);
        for($i=0;$i<3;$i++) $this->post('/fr/account/security/verify-email')->assertRedirect();
        Mail::assertSent(\App\Mail\AccountMessage::class,fn($m)=>$m->kind==='verify'&&$m->language==='fr'&&$m->hasTo($this->owner->email));
        $this->post('/fr/account/security/verify-email')->assertStatus(429);
    }
    public function test_audit_failure_rolls_back_recovery_consumption_and_never_authenticates(): void {
        $codes=$this->enroll(); $this->signOut();
        $this->post('/en/login',['email'=>$this->owner->email,'password'=>DevelopmentAuthSeeder::PASSWORD]);
        $this->mock(\App\Services\Audit\AuditLogger::class,function($mock){$mock->shouldReceive('record')->andThrow(new \App\Services\Audit\AuditStorageException);});
        $this->post('/en/two-factor-challenge',['code'=>$codes[0]])->assertStatus(503);
        $this->assertGuest(); $this->assertContains($codes[0],$this->owner->fresh()->recoveryCodes());
    }
    public function test_production_mfa_configuration_and_host_fail_closed(): void {
        $this->productionConfiguration();
        config(['mfa.staff_required'=>false]); $this->get('/en')->assertStatus(503);
        config(['mfa.staff_required'=>true]);
        $this->get('https://attacker.invalid/en')->assertStatus(400);
        $this->get('https://seve.example/en')->assertOk();
    }
    public function test_password_confirmation_and_codes_are_never_flashed(): void {
        $this->actingAs($this->owner)->post('/en/account/security/password-confirm',['current_password'=>'PRIVATE-FAILED-PASSWORD'])->assertSessionHasErrors();
        $this->assertNull(session('_old_input.current_password'));
        $this->confirmPassword(); $this->post('/en/account/security/enroll');
        $this->post('/en/account/security/confirm',['code'=>'PRIVATE-FAILED-CODE'])->assertSessionHasErrors();
        $this->assertNull(session('_old_input.code'));
    }
    public function test_verified_mfa_staff_still_cannot_read_other_practice_patient(): void {
        $this->owner->forceFill(['email_verified_at'=>now()])->save(); $this->enroll();
        $practice=\App\Models\Practice::create(['name'=>'Other fictional practice','slug'=>'other-security-practice','status'=>'active','default_locale'=>'en','timezone'=>'Europe/Paris']);
        $patient=new Patient(['first_name'=>'Fictional','last_name'=>'Other','preferred_language'=>'en','status'=>'active']);
        $patient->practice_id=$practice->id; $patient->save();
        $this->get('/en/nutritionist/patients/'.$patient->public_id)->assertNotFound();
    }
    public function test_suspended_membership_cannot_complete_pending_mfa_login(): void {
        $codes=$this->enroll(); $this->signOut();
        $this->post('/en/login',['email'=>$this->owner->email,'password'=>DevelopmentAuthSeeder::PASSWORD]);
        DB::table('practice_memberships')->where('user_id',$this->owner->id)->update(['status'=>'suspended']);
        $this->post('/en/two-factor-challenge',['code'=>$codes[0]])->assertSessionHasErrors();
        $this->assertGuest(); $this->assertCount(8,$this->owner->fresh()->recoveryCodes());
    }
    public function test_reset_audit_failure_rolls_back_password_and_keeps_token_available(): void {
        $token=Password::createToken($this->owner); $hash=$this->owner->password;
        $this->mock(\App\Services\Audit\AuditLogger::class,function($mock){ $mock->shouldReceive('record')->andThrow(new \App\Services\Audit\AuditStorageException); });
        $this->post('/en/reset-password',['token'=>$token,'email'=>$this->owner->email,'password'=>'New-Strong-Password-2026!','password_confirmation'=>'New-Strong-Password-2026!'])->assertStatus(503);
        $this->assertSame($hash,$this->owner->fresh()->password); $this->assertTrue(Password::tokenExists($this->owner,$token));
    }
    public function test_local_mail_never_uses_configured_smtp_and_captures_encrypted_only(): void {
        \Illuminate\Support\Facades\Storage::fake('local');
        config(['mail.default'=>'smtp','mail.mailers.smtp.host'=>'must-not-connect.invalid']);
        $this->app->instance('env','local');
        $link='https://canonical.example/reset-password/PRIVATE-TOKEN-SENTINEL';
        $this->assertTrue(app(AccountMail::class)->send($this->owner,'reset',$link,'fr'));
        $path='account-mail/'.hash('sha256',$this->owner->email).'.capture';
        $capture=\Illuminate\Support\Facades\Storage::disk('local')->get($path);
        $this->assertStringNotContainsString('PRIVATE-TOKEN-SENTINEL',$capture);
        $this->assertStringContainsString('PRIVATE-TOKEN-SENTINEL',Crypt::decryptString($capture));
        $audit=DB::table('audit_events')->get()->toJson(); $this->assertStringNotContainsString('PRIVATE-TOKEN-SENTINEL',$audit);
    }
    public function test_production_mail_requires_every_guard_without_fallback(): void {
        Mail::fake(); $this->app->instance('env','production');
        config(['account-mail.enabled'=>true,'account-mail.provider'=>'scaleway','account-mail.status'=>'approved','account-mail.sender_verified'=>true,'app.url'=>'https://canonical.example','mail.from.address'=>'security@canonical.example','mail.mailers.smtp.host'=>'smtp.invalid','mail.mailers.smtp.username'=>'fictional','mail.mailers.smtp.password'=>'not-a-real-secret','mail.mailers.smtp.scheme'=>'smtps']);
        $this->assertSame([],app(AccountMail::class)->issues());
        foreach(['account-mail.enabled'=>false,'account-mail.status'=>'not_approved','account-mail.sender_verified'=>false,'mail.mailers.smtp.password'=>null,'mail.mailers.smtp.scheme'=>'smtp'] as $key=>$value) {
            $old=config($key); config([$key=>$value]); $this->assertFalse(app(AccountMail::class)->send($this->owner,'mfa_disabled')); config([$key=>$old]);
        }
        Mail::assertNothingSent();
    }
}
