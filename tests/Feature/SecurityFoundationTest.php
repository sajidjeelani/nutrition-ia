<?php
namespace Tests\Feature;
use App\Models\{AuditEvent, Consultation, ConsultationConsent, Patient, Practice, PracticeMembership, User};
use App\Services\Audit\{AuditLogger, AuditStorageException};
use Database\Seeders\{DevelopmentClinicalSeeder, DevelopmentAuthSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Auth, DB, Http, Log};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;
class SecurityFoundationTest extends TestCase
{
    use RefreshDatabase;
    private User $owner;
    private Patient $patient;
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite',config('database.default'));
        $this->assertSame(':memory:',config('database.connections.sqlite.database'));
        Http::preventStrayRequests();
        $this->seed([DevelopmentClinicalSeeder::class,DevelopmentAuthSeeder::class]);
        $this->owner=User::where('email',DevelopmentAuthSeeder::EMAIL)->firstOrFail();
        $this->actingAs($this->owner);
        $this->patient=Patient::firstOrFail();
    }
    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard=null)
    {
        session()->forget(['password_hash_web','current_practice_id']);
        return parent::actingAs($user,$guard);
    }
    private function start(): Consultation
    {
        $this->post('/en/nutritionist/patients/'.$this->patient->public_id.'/consultations',['reason_for_visit'=>'Fictional security QA','consultation_language'=>'en'])->assertRedirect();
        return Consultation::latest('id')->firstOrFail();
    }
    private function consentUrl(Consultation $c): string { return '/en/nutritionist/consultations/'.$c->public_id.'/recording-consent'; }
    private function member(string $role, ?Practice $practice=null): User
    {
        $practice??=$this->patient->practice;
        $u=User::create(['name'=>'Fictional security member','email'=>Str::uuid().'@example.test','password'=>'Security-Testing-2026!']);
        $m=new PracticeMembership(['role'=>$role,'status'=>'active','joined_at'=>now()]);$m->practice_id=$practice->id;$m->user_id=$u->id;$m->save();return $u;
    }
    public function test_access_audit_is_scoped_minimized_and_uses_random_request_id(): void
    {
        $response=$this->withHeaders(['X-Request-ID'=>'untrusted-secret','User-Agent'=>'Chrome/123 SECRET-UA'])->get('/en/nutritionist/patients/'.$this->patient->public_id)->assertOk();
        $event=AuditEvent::where('action','patient.view')->sole();
        $this->assertEquals($this->owner->id,$event->actor_user_id);$this->assertEquals($this->patient->practice_id,$event->practice_id);$this->assertEquals($this->patient->id,$event->patient_id);
        $this->assertTrue(Str::isUuid($event->request_id));$response->assertHeader('X-Request-ID',$event->request_id);$this->assertNotSame('untrusted-secret',$event->request_id);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/',$event->ip_hash);$this->assertSame('Chrome',$event->user_agent_summary);$this->assertNull($event->metadata);
        $this->assertStringNotContainsString($this->patient->full_name,$event->toJson());
    }
    public function test_audit_actions_and_metadata_are_closed_allowlists(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        app(AuditLogger::class)->record('patient.view',$this->patient,['transcript'=>'SECRET-CONTENT']);
    }
    public function test_unknown_audit_action_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);app(AuditLogger::class)->record('arbitrary.action');
    }
    public function test_event_is_append_only_and_duplicate_same_request_event_is_ignored(): void
    {
        request()->attributes->set('security_request_id',(string)Str::uuid());$logger=app(AuditLogger::class);
        $logger->record('patient.view',$this->patient);$logger->record('patient.view',$this->patient);
        $this->assertDatabaseCount('audit_events',1);
        try { AuditEvent::first()->update(['action'=>'patient.updated']);$this->fail(); }catch(\LogicException){}
        $this->expectException(\LogicException::class);AuditEvent::first()->delete();
    }
    public function test_critical_write_and_audit_commit_once_and_failure_rolls_both_back(): void
    {
        $data=['first_name'=>'Fictional','last_name'=>'Audit','preferred_language'=>'en','status'=>'active'];
        $this->post('/en/nutritionist/patients',$data)->assertRedirect();
        $this->assertSame(1,AuditEvent::where('action','patient.created')->count());$count=Patient::count();
        $mock=\Mockery::mock(AuditLogger::class);$mock->shouldReceive('record')->andThrow(new AuditStorageException);$this->app->instance(AuditLogger::class,$mock);
        $this->post('/en/nutritionist/patients',array_replace($data,['last_name'=>'Rollback']))->assertStatus(503);
        $this->assertSame($count,Patient::count());$this->assertSame(1,AuditEvent::where('action','patient.created')->count());
    }
    public function test_login_cannot_succeed_if_required_audit_is_unavailable(): void
    {
        Auth::logout();$mock=\Mockery::mock(AuditLogger::class);$mock->shouldReceive('record')->andThrow(new AuditStorageException);$this->app->instance(AuditLogger::class,$mock);
        $this->post('/en/login',['email'=>DevelopmentAuthSeeder::EMAIL,'password'=>DevelopmentAuthSeeder::PASSWORD])->assertStatus(503);$this->assertGuest();
    }
    public function test_read_audit_failure_does_not_break_authorized_page(): void
    {
        $mock=\Mockery::mock(AuditLogger::class);$mock->shouldReceive('record')->andThrow(new AuditStorageException);$this->app->instance(AuditLogger::class,$mock);
        $this->get('/en/nutritionist/patients/'.$this->patient->public_id)->assertOk();
    }
    public function test_owner_admin_filters_and_cross_practice_audit_scope(): void
    {
        $this->get('/en/nutritionist/patients/'.$this->patient->public_id)->assertOk();
        $other=Practice::create(['name'=>'Fictional other practice','slug'=>'security-other','default_locale'=>'en','timezone'=>'UTC','status'=>'active']);
        $admin=$this->member('admin',$other);
        session()->forget('current_practice_id');$this->actingAs($admin)->get('/en/practice/security?action=patient.view')->assertOk()->assertDontSee('patient.view</td>',false);
        session()->forget('current_practice_id');$this->actingAs($this->owner);
        foreach(['en','fr'] as $locale)$this->get('/'.$locale.'/practice/security?action=patient.view&actor='.$this->owner->id.'&date='.now()->format('Y-m-d'))->assertOk()->assertSee('patient.view</td>',false)->assertDontSee($this->patient->full_name);
        $this->get('/en/practice/security?action=unknown')->assertSessionHasErrors('action');
        $this->get('/en/practice/security?actor=not-a-number')->assertSessionHasErrors('actor');
    }
    public function test_practitioner_and_patient_cannot_access_practice_audit(): void
    {
        $staff=$this->member('practitioner');session()->forget('current_practice_id');$this->actingAs($staff)->get('/en/practice/security')->assertForbidden();
        $user=User::create(['name'=>'Fictional patient','email'=>'patient-security@example.test','password'=>'Security-Testing-2026!']);
        $this->patient->forceFill(['user_id'=>$user->id,'portal_status'=>'active'])->save();
        session()->forget('current_practice_id');$this->actingAs($user)->get('/en/practice/security')->assertForbidden();
        $this->get('/en/patient')->assertOk();$this->get('/en/nutritionist/patients')->assertForbidden();
    }
    public function test_consent_obtain_withdraw_and_fresh_consent_persist_history(): void
    {
        $c=$this->start();$base='/en/nutritionist/consultations/'.$c->public_id;
        $this->get($base.'/recording-authorisation')->assertStatus(409)->assertJsonPath('allowed',false);
        $this->postJson($this->consentUrl($c),['action'=>'obtain'])->assertUnprocessable();
        $this->post($this->consentUrl($c),['action'=>'obtain','acknowledgement'=>1])->assertRedirect();
        $this->get($base.'/recording-authorisation')->assertOk()->assertJsonPath('allowed',true);
        $first=ConsultationConsent::sole();$this->assertEquals($c->practice_id,$first->practice_id);$this->assertEquals($c->patient_id,$first->patient_id);$this->assertEquals($this->owner->id,$first->recorded_by_user_id);
        $this->get($base.'/workspace')->assertOk()->assertSee('data-recording-authorized="1"',false)->assertDontSee('type="checkbox"',false);
        $this->post($this->consentUrl($c),['action'=>'withdraw'])->assertRedirect();$this->assertNotNull($first->fresh()->withdrawn_at);
        $this->get($base.'/recording-authorisation')->assertStatus(409);
        $this->post($this->consentUrl($c),['action'=>'obtain','acknowledgement'=>1])->assertRedirect();$this->assertDatabaseCount('consultation_consents',2);
        $this->assertSame(2,AuditEvent::where('action','recording_consent.obtained')->count());$this->assertSame(1,AuditEvent::where('action','recording_consent.withdrawn')->count());
    }
    public function test_no_stored_audio_without_consent_and_temporary_upload_is_deleted(): void
    {
        $c=$this->start();$audio=UploadedFile::fake()->createWithContent('fictional.wav','RIFF fictional audio');$path=$audio->getPathname();
        $this->post('/en/nutritionist/consultations/'.$c->public_id.'/analyze',['audio'=>$audio,'consent'=>1,'fictional_consent'=>1,'include_context'=>0],['Accept'=>'application/json'])->assertStatus(409);
        $this->assertFileDoesNotExist($path);Http::assertNothingSent();$this->assertDatabaseCount('consultation_transcripts',0);
    }
    public function test_consent_cross_practice_and_completed_consultation_are_denied(): void
    {
        $c=$this->start();$other=Practice::create(['name'=>'Other','slug'=>'consent-other','default_locale'=>'en','timezone'=>'UTC','status'=>'active']);
        $admin=$this->member('admin',$other);session()->forget('current_practice_id');$this->actingAs($admin)->post($this->consentUrl($c),['action'=>'obtain','acknowledgement'=>1])->assertForbidden();
        session()->forget('current_practice_id');$this->actingAs($this->owner);$c->forceFill(['status'=>'completed'])->save();
        $this->post($this->consentUrl($c),['action'=>'obtain','acknowledgement'=>1])->assertStatus(409);$this->assertDatabaseCount('consultation_consents',0);
    }
    public function test_headers_cache_and_no_production_eval(): void
    {
        $response=$this->get('/en/nutritionist/patients')->assertOk()->assertHeader('X-Content-Type-Options','nosniff')->assertHeader('X-Frame-Options','DENY')->assertHeader('Referrer-Policy','no-referrer');
        $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));$this->assertStringNotContainsString('unsafe-eval',$response->headers->get('Content-Security-Policy'));
        Auth::logout();$this->get('/en')->assertOk()->assertDontSee('security.audit_unavailable');
    }
    public function test_unsafe_production_configuration_and_seeded_identities_fail_closed(): void
    {
        $this->app->instance('env','production');$this->get('/en')->assertStatus(503)->assertDontSee('APP_KEY');
        $this->productionConfiguration();$this->get('/en')->assertOk()->assertHeader('Strict-Transport-Security','max-age=31536000');
        User::create(['name'=>'Fictional fixture','email'=>'fixture@example.test','password'=>'Security-Testing-2026!']);$this->get('/en')->assertStatus(503);
    }
    public function test_all_development_routes_fail_closed_in_production(): void
    {
        $this->productionConfiguration();$count=0;
        foreach(\Illuminate\Support\Facades\Route::getRoutes() as $route){
            if(!preg_match('#/(previews|development|poc)(/|$)#',$route->uri()))continue;
            $path=preg_replace_callback('/\{([^}]+)\}/',fn($m)=>$m[1]==='locale'?'en':'fictional-reference',$route->uri());
            $method=in_array('GET',$route->methods(),true)?'GET':$route->methods()[0];
            $this->call($method,'/'.$path)->assertNotFound();$count++;
        }
        $this->assertGreaterThan(20,$count);Http::assertNothingSent();
    }
    public function test_sanitized_logs_exclude_provider_and_validation_sentinels(): void
    {
        $logs=[];Log::listen(function($e)use(&$logs){$logs[]=[$e->message,$e->context];});
        $c=$this->start();config(['voice-poc.api_key'=>'SENTINEL-KEY']);Http::fake(['api.openai.com/*'=>Http::response(['error'=>['message'=>'SENTINEL-PROVIDER-HEALTH']],503)]);
        $this->postJson('/en/nutritionist/consultations/'.$c->public_id.'/document',['consent'=>1,'fictional_consent'=>1,'include_context'=>0,'transcript'=>'SENTINEL-TRANSCRIPT'])->assertStatus(503);
        $this->postJson('/en/nutritionist/patients',['first_name'=>[],'last_name'=>'SENTINEL-COMMENT'])->assertUnprocessable();
        Auth::logout();$this->post('/en/login',['email'=>'sentinel-login@example.test','password'=>'SENTINEL-PASSWORD'])->assertSessionHasErrors('email');
        $this->assertNotEmpty($logs);$this->assertStringNotContainsString('SENTINEL',strtoupper(json_encode($logs)));
        $event=AuditEvent::where('action','authentication.login_failed')->firstOrFail();$this->assertArrayHasKey('email_hash',$event->metadata);$this->assertStringNotContainsString('sentinel',$event->toJson());
    }
    public function test_failure_after_success_audit_rolls_back_the_whole_write(): void
    {
        \Illuminate\Support\Facades\Event::listen('eloquent.created: '.Patient::class, fn()=>throw new \RuntimeException('isolated failure'));
        $before=Patient::count();
        $this->postJson('/en/nutritionist/patients',['first_name'=>'Fictional','last_name'=>'Failure','status'=>'active','preferred_language'=>'en'])->assertStatus(500);
        $this->assertSame($before,Patient::count());$this->assertSame(0,AuditEvent::where('action','patient.created')->count());
    }
    public function test_consent_composite_foreign_key_rejects_unrelated_patient(): void
    {
        $c=$this->start();$this->post($this->consentUrl($c),['action'=>'obtain','acknowledgement'=>1])->assertRedirect();
        $values=ConsultationConsent::sole()->getAttributes();unset($values['id']);$values['public_id']=(string)Str::uuid();$values['patient_id']=999999;
        $this->expectException(\Illuminate\Database\QueryException::class);DB::table('consultation_consents')->insert($values);
    }
    public function test_manual_pruning_dry_run_and_no_clinical_deletion(): void
    {
        request()->attributes->set('security_request_id',(string)Str::uuid());app(AuditLogger::class)->record('patient.view',$this->patient);
        DB::table('audit_events')->update(['occurred_at'=>now()->subDays(200)]);
        $this->artisan('security:prune-audit --dry-run')->assertSuccessful();$this->assertDatabaseCount('audit_events',1);
        $this->artisan('security:prune-audit')->assertSuccessful();$this->assertDatabaseCount('audit_events',0);$this->assertDatabaseCount('patients',1);
        $this->artisan('seve:security-check')->assertSuccessful();
    }
}
