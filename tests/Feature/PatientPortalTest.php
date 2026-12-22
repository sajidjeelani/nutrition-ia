<?php

namespace Tests\Feature;

use App\Models\{Patient, User, PatientPortalInvitation, Practice, PracticeMembership, Consultation, ClinicalDocument, HealthLiteracyAnnotation, NutritionPlan};
use App\Services\Portal\PortalAccessStore;
use App\Services\Clinical\{ConsultationStore, NutritionPlanStore, CurrentPractitioner, PatientMaterialSources, HealthLiteracyStore};
use App\Services\AI\{NutritionPlanService, HealthLiteracyService};
use Database\Seeders\{DevelopmentAuthSeeder, DevelopmentClinicalSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Auth, DB, Hash, Http, Event};
use Illuminate\Support\Str;
use Tests\TestCase;

class PatientPortalTest extends TestCase
{
    use RefreshDatabase;
    private User $owner;
    private Patient $patient;
    private const PASSWORD = 'Portal-Fictional-2026!';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        Http::preventStrayRequests();
        $this->seed([DevelopmentClinicalSeeder::class, DevelopmentAuthSeeder::class]);
        $this->owner = User::where('email', DevelopmentAuthSeeder::EMAIL)->firstOrFail();
        $this->patient = Patient::firstOrFail();
        $this->staff();
    }

    private function staff(): void { $this->identity($this->owner); }
    private function identity(User $user): void
    {
        session()->forget(['password_hash_web', 'current_practice_id']);
        $this->actingAs($user);
    }
    private function guest(): void { Auth::logout(); session()->forget('password_hash_web'); }
    private function access(?Patient $p = null): string { return '/en/practice/patients/'.($p ?? $this->patient)->public_id.'/portal'; }
    private function invite(?Patient $p = null): string
    {
        $p ??= $this->patient;
        return basename(app(PortalAccessStore::class)->invite($p, $p->email, 'en'));
    }
    private function activate(?Patient $p = null): User
    {
        $token = $this->invite($p);
        return app(PortalAccessStore::class)->activate($token, self::PASSWORD, 'en');
    }
    private function otherPatient(): Patient
    {
        $p = new Patient(['first_name'=>'Fictional', 'last_name'=>'Second', 'email'=>Str::uuid().'@example.test','preferred_language'=>'en','status'=>'active']);
        $p->practice_id = $this->patient->practice_id;
        $p->save();
        return $p;
    }
    private function plan(Patient $p): NutritionPlan
    {
        $this->staff();
        $c = new Consultation(['consultation_language'=>'en']);
        $c->forceFill(['practice_id'=>$p->practice_id,'patient_id'=>$p->id,'practitioner_id'=>app(CurrentPractitioner::class)->resolve()->id,'status'=>'in_progress','started_at'=>now()])->save();
        $content = ConsultationStore::blank();
        $content['nutrition_goals'] = 'Eat breakfast';
        app(ConsultationStore::class)->save($c, ['transcript'=>'PRIVATE-TRANSCRIPT','documentation'=>$content,'review'=>['format'=>'general','sections'=>array_fill_keys(ConsultationStore::reviewKeys('general'),['reviewed'=>true,'needs_clarification'=>false])]]);
        $plan = array_fill_keys(NutritionPlanService::FIELDS, null);
        $plan['plan_title']='Fictional oats plan'; $plan['primary_goals']='Include protein'; $plan['practitioner_notes']='PRIVATE-NOTE'; $plan['uncertain_or_missing_information']='PRIVATE-UNCERTAINTY';
        $plan['meal_days']=[['_id'=>(string)Str::uuid(),'day'=>1,'meals'=>[['_id'=>(string)Str::uuid(),'meal_type'=>'breakfast','title'=>'Oats','description'=>'Include protein.','ingredients'=>[['_id'=>(string)Str::uuid(),'name'=>'Oats','amount'=>40,'unit'=>'g']],'portion_guidance'=>null,'preparation_steps'=>[],'nutrition'=>array_fill_keys(['calories_kcal','protein_g','carbohydrate_g','fat_g','fibre_g','source'],null),'notes'=>null,'evidence'=>[]]]]];
        $record=app(NutritionPlanStore::class)->save($c->fresh(),['public_id'=>(string)Str::uuid(),'version'=>0,'locale'=>'en','patient_visible_notes'=>false,'plan'=>$plan,'states'=>[[['reviewed'=>true,'needs_changes'=>false,'reasons'=>[]]]],'goal_ids'=>[(string)Str::uuid()]]);
        app(NutritionPlanStore::class)->approve($record,$record->version);
        return $record->fresh();
    }
    private function checkins(NutritionPlan $p): array
    {
        return ['date'=>$p->starts_on->format('Y-m-d'),'meals'=>[['id'=>$p->meals->first()->public_id,'status'=>'completed','note'=>'Fictional breakfast']],'goals'=>[['id'=>$p->goals->first()->public_id,'status'=>'working','note'=>null]],'daily'=>['status'=>'okay','note'=>'Fictional day']];
    }

    public function test_invitation_hash_expiry_reissue_and_revocation()
    {
        $token=$this->invite(); $row=PatientPortalInvitation::first();
        $this->assertSame(hash('sha256',$token),$row->token_hash);
        $this->assertStringNotContainsString($token,$row->toJson());
        $this->assertEqualsWithDelta(72,now()->diffInHours($row->expires_at),0.01);
        $new=$this->invite(); $this->assertNotSame($token,$new);
        $this->guest(); $this->get('/en/patient/activate/'.$token)->assertNotFound();
        $this->get('/en/patient/activate/'.$new)->assertOk()->assertSee($this->patient->email)->assertDontSee('PRIVATE-');
        $this->staff(); $this->put($this->access(),['action'=>'revoke'])->assertRedirect();
        $this->guest(); $this->get('/en/patient/activate/'.$new)->assertNotFound();
    }
    public function test_expired_invalid_accepted_and_inactive_practice_tokens_fail()
    {
        $token=$this->invite(); PatientPortalInvitation::first()->update(['expires_at'=>now()->subSecond()]);
        $this->guest(); $this->get('/en/patient/activate/'.$token)->assertNotFound(); $this->get('/en/patient/activate/bad')->assertNotFound();
        $this->staff(); $token=$this->invite(); $this->patient->practice->update(['status'=>'inactive']);
        $this->guest(); $this->get('/en/patient/activate/'.$token)->assertNotFound();
    }
    public function test_activation_is_atomic_preserves_patient_and_creates_no_staff_membership()
    {
        $id=$this->patient->id; $token=$this->invite(); $this->guest();
        $this->post('/en/patient/activate/'.$token,['password'=>self::PASSWORD,'password_confirmation'=>self::PASSWORD])->assertRedirect('/en/patient');
        $u=Auth::user(); $this->assertTrue(Hash::check(self::PASSWORD,$u->password));
        $this->assertSame($u->id,$this->patient->fresh()->user_id); $this->assertSame($id,$this->patient->fresh()->id);
        $this->assertSame('active',$this->patient->fresh()->portal_status); $this->assertSame(0,$u->memberships()->count());
        $this->assertSame('accepted',PatientPortalInvitation::first()->status);
        $this->post('/en/patient/logout')->assertRedirect('/en/patient/login'); $this->get('/en/patient/activate/'.$token)->assertNotFound();
    }
    public function test_patient_activation_uses_eight_character_minimum_in_both_locales()
    {
        $token=$this->invite(); $this->guest();
        foreach (['en','fr'] as $locale) {
            $this->get('/'.$locale.'/patient/activate/'.$token)->assertOk()->assertSee('minlength="8"', false)->assertSee($locale==='en'?'At least 8 characters':'Au moins 8 caractères');
        }
        $this->post('/en/patient/activate/'.$token,['password'=>'Abcde1!','password_confirmation'=>'Abcde1!'])->assertSessionHasErrors('password');
        $this->assertNull($this->patient->fresh()->user_id);
        $this->post('/en/patient/activate/'.$token,['password'=>'Abcdef1!','password_confirmation'=>'Abcdef1!'])->assertRedirect('/en/patient');
        $this->assertTrue(Hash::check('Abcdef1!', Auth::user()->password));
    }
    public function test_activation_failure_rolls_back_all_identity_and_link_changes()
    {
        $token=$this->invite(); $before=User::count();
        Event::listen('eloquent.updated: '.Patient::class,function($p){if($p->user_id)throw new \RuntimeException('isolated simulated failure');});
        try { app(PortalAccessStore::class)->activate($token,self::PASSWORD,'en'); $this->fail('Expected rollback'); } catch(\RuntimeException $e) { $this->assertSame('isolated simulated failure',$e->getMessage()); }
        $this->assertSame($before,User::count()); $this->assertNull($this->patient->fresh()->user_id);
        $this->assertSame('pending',PatientPortalInvitation::first()->status);
    }
    public function test_existing_email_and_confirmation_are_rejected_without_linking()
    {
        $this->post($this->access().'/invitations',['email'=>$this->owner->email,'email_confirmation'=>$this->owner->email])->assertSessionHasErrors('email');
        $this->post($this->access().'/invitations',['email'=>$this->patient->email,'email_confirmation'=>'different@example.test'])->assertSessionHasErrors('email');
        $this->assertDatabaseCount('patient_portal_invitations',0); $this->assertNull($this->patient->fresh()->user_id);
    }
    public function test_production_sender_fails_closed_and_no_token_or_state_is_saved()
    {
        $this->productionConfiguration();
        $this->withSession(['_token'=>'portal-csrf'])->post($this->access().'/invitations',['_token'=>'portal-csrf','email'=>$this->patient->email,'email_confirmation'=>$this->patient->email])->assertStatus(503);
        $this->assertDatabaseCount('patient_portal_invitations',0); $this->assertSame('disabled',$this->patient->fresh()->portal_status);
    }
    public function test_patient_login_session_logout_and_staff_boundary()
    {
        $u=$this->activate(); $this->guest(); $this->withSession(['current_practice_id'=>999,'url.intended'=>'https://example.test/unsafe']); $id=session()->getId();
        $this->post('/en/patient/login',['email'=>strtoupper($u->email),'password'=>self::PASSWORD])->assertRedirect('/en/patient');
        $this->assertAuthenticatedAs($u); $this->assertNotSame($id,session()->getId()); $this->assertNull(session('current_practice_id')); $this->assertNull(session('url.intended'));
        foreach(['/en/nutritionist/patients','/en/practice/team','/en/account','/en/application'] as $url) $this->get($url)->assertForbidden();
        $this->post('/en/patient/logout')->assertRedirect('/en/patient/login'); $this->assertGuest();
        $this->get('/fr/patient')->assertRedirect('/fr/patient/login');
        $this->post('/en/login',['email'=>$u->email,'password'=>self::PASSWORD])->assertSessionHasErrors('email'); $this->assertGuest();
        $this->post('/en/patient/login',['email'=>$this->owner->email,'password'=>DevelopmentAuthSeeder::PASSWORD])->assertSessionHasErrors('email'); $this->assertGuest();
        $this->staff(); $this->withSession(['current_practice_id'=>$this->patient->practice_id])->get('/en/patient')->assertForbidden();
        $this->assertSame($this->patient->practice_id,session('current_practice_id'));
    }
    public function test_patient_login_rate_limit_generic_failures_and_no_password_flash()
    {
        $u=$this->activate(); $this->guest();
        for($i=0;$i<5;$i++) $this->post('/en/patient/login',['email'=>$u->email,'password'=>'wrong'])->assertSessionHasErrors('email');
        $this->post('/en/patient/login',['email'=>$u->email,'password'=>self::PASSWORD])->assertSessionHasErrors('email');
        $this->assertGuest(); $this->assertNull(session()->getOldInput('password'));
    }
    public function test_portal_status_user_status_archive_and_practice_status_revalidated()
    {
        $u=$this->activate(); $this->identity($u); $this->get('/en/patient')->assertOk();
        $this->patient->fresh()->forceFill(['portal_status'=>'suspended'])->save(); $this->get('/en/patient')->assertForbidden();
        $this->patient->fresh()->forceFill(['portal_status'=>'active','archived_at'=>now()])->save(); $this->get('/en/patient')->assertForbidden();
        $this->patient->fresh()->forceFill(['archived_at'=>null])->save(); $this->patient->practice->update(['status'=>'inactive']); $this->get('/en/patient')->assertForbidden();
        $this->patient->practice->update(['status'=>'active']); $u->forceFill(['status'=>'disabled'])->save(); $this->identity($u); $this->get('/en/patient')->assertRedirect('/en/patient/login'); $this->assertGuest();
    }
    public function test_checkins_update_in_place_reload_and_suspension_preserves_data()
    {
        $plan=$this->plan($this->patient); $u=$this->activate(); $this->identity($u); $url='/en/patient/plans/'.$plan->public_id.'/check-ins'; $data=$this->checkins($plan);
        $this->post($url,$data)->assertRedirect(); $this->get($url)->assertOk()->assertSee('Fictional breakfast')->assertSee('Fictional day');
        $ids=[]; foreach(['meal_check_ins','goal_check_ins','daily_check_ins'] as $t) $ids[$t]=DB::table($t)->sole()->id;
        $data['daily']['note']='Updated fictional day'; $this->post($url,$data)->assertRedirect();
        foreach($ids as $t=>$id){$this->assertDatabaseCount($t,1);$this->assertSame($id,DB::table($t)->sole()->id);}
        $this->get($url)->assertSee('Updated fictional day');
        $this->staff(); $this->put($this->access(),['action'=>'suspend'])->assertRedirect();
        $this->identity($u); $this->post($url,$data)->assertForbidden();
        $this->staff(); $this->put($this->access(),['action'=>'reactivate'])->assertRedirect();
        $this->identity($u); $this->get($url)->assertOk()->assertSee('Updated fictional day');
        $this->post($url,$data+['patient_id'=>$this->patient->id])->assertSessionHasErrors('patient_id');
    }
    public function test_checkin_shows_localized_meal_type_and_patient_facing_goal_without_changing_saved_text()
    {
        $plan = $this->plan($this->patient);
        $goal = $plan->goals->firstOrFail();
        $original = 'The patient reports wanting to improve overall health and fitness and asks whether weight reduction may be appropriate. No weight-loss goal is established here.';
        $goal->forceFill(['content' => $original])->save();
        $this->identity($this->activate());

        $this->get('/en/patient/progress')->assertOk()
            ->assertSee('Breakfast')->assertSee('portal-checkin-food', false)->assertSee('Oats')
            ->assertSee('You told us you want to improve your overall health and fitness')
            ->assertDontSee('The patient reports');
        $this->get('/fr/patient/progress')->assertOk()->assertSee('Petit-déjeuner')->assertSee('Oats');
        $this->assertSame($original, $goal->fresh()->content);
    }
    public function test_other_patients_valid_plan_meal_and_goal_ids_are_rejected_atomically()
    {
        $a=$this->plan($this->patient); $b=$this->plan($this->otherPatient()); $u=$this->activate(); $this->identity($u);
        $this->get('/en/patient/plans/'.$b->public_id)->assertNotFound();
        $this->post('/en/patient/plans/'.$b->public_id.'/check-ins',$this->checkins($b))->assertNotFound();
        $data=$this->checkins($a); $data['goals'][0]['id']=$b->goals->first()->public_id;
        $this->post('/en/patient/plans/'.$a->public_id.'/check-ins',$data)->assertSessionHasErrors('check_in');
        $this->assertDatabaseCount('meal_check_ins',0);
        $data=$this->checkins($a); $data['meals'][0]['id']=$b->meals->first()->public_id;
        $this->post('/en/patient/plans/'.$a->public_id.'/check-ins',$data)->assertSessionHasErrors('check_in');
        $this->assertDatabaseCount('daily_check_ins',0);
    }
    public function test_approved_plan_projection_contains_no_internal_data_and_drafts_are_hidden()
    {
        $plan=$this->plan($this->patient); $u=$this->activate(); $this->identity($u);
        foreach(['en','fr'] as $locale){
            $this->get('/'.$locale.'/patient')->assertOk()->assertSee('Include protein')->assertDontSee('PRIVATE-');
            $this->get('/'.$locale.'/patient/plans/'.$plan->public_id)->assertOk()->assertSee('Oats')->assertDontSee('PRIVATE-')->assertDontSee('review_reasons')->assertDontSee('transcript');
            $this->get('/'.$locale.'/patient/account')->assertOk()->assertSee('name="current_password"',false);
        }
        $plan->forceFill(['status'=>'draft'])->save();
        $this->get('/en/patient/plans/'.$plan->public_id)->assertNotFound(); $this->get('/en/patient/progress')->assertOk()->assertDontSee('Oats');
    }
    private function document(NutritionPlan $plan, string $type = 'consultation_summary'): ClinicalDocument
    {
        $d=new ClinicalDocument;
        $d->forceFill(['practice_id'=>$plan->practice_id,'patient_id'=>$plan->patient_id,'consultation_id'=>$plan->consultation_id,'practitioner_id'=>$plan->practitioner_id,
            'template_id'=>$type,'template_snapshot'=>[],'document_type'=>$type,'locale'=>'en','title'=>'Fictional shared summary','document_date'=>now()->toDateString(),
            'patient_copy'=>true,'include_patient'=>true,'status'=>'approved','closing'=>'Take care','internal_practitioner_note'=>'PRIVATE-DOCUMENT','approved_at'=>now()])->save();
        foreach(['summary'=>['Include protein.',true],'internal'=>['PRIVATE-SECTION',false],'practitioner_notes'=>['PRIVATE-CLINICAL',true]] as $key=>[$content,$visible]) {
            $s=new \App\Models\ClinicalDocumentSection;
            $s->forceFill(['practice_id'=>$plan->practice_id,'patient_id'=>$plan->patient_id,'clinical_document_id'=>$d->id,'section_key'=>$key,'heading'=>ucfirst($key),'content'=>$content,'position'=>1,'patient_visible'=>$visible])->save();
        }
        return $d;
    }

    private function annotation($source, string $explanation, string $status='accepted', string $locale='en', bool $stale=false): void
    {
        $sections=app(PatientMaterialSources::class)->sections($source); $key=array_key_first($sections); $text=$sections[$key]; $start=mb_strpos($text,'protein');
        $a=new HealthLiteracyAnnotation;
        $a->forceFill(['practice_id'=>$source->practice_id,'patient_id'=>$source->patient_id,'created_by_practitioner_id'=>$source->practitioner_id,
            'source_type'=>$source instanceof NutritionPlan?'nutrition_plan':'clinical_document','source_public_id'=>$source->public_id,
            'nutrition_plan_id'=>$source instanceof NutritionPlan?$source->id:null,'clinical_document_id'=>$source instanceof ClinicalDocument?$source->id:null,
            'source_section'=>$key,'source_signature'=>HealthLiteracyService::signature($text),'source_digest'=>hash('sha256',$stale?'old text':$text),
            'term'=>'protein','occurrence_index'=>0,'start_offset'=>$start,'end_offset'=>$start+7,'explanation'=>$explanation,'locale'=>$locale,'review_status'=>$status,'origin'=>'manual'])->save();
    }

    public function test_document_and_literacy_allowlists_reject_hidden_types_stale_wrong_locale_and_other_patient()
    {
        $plan=$this->plan($this->patient);$this->annotation($plan,'CURRENT-EXPLANATION');$this->annotation($plan,'HIDDEN-DRAFT','draft');$this->annotation($plan,'HIDDEN-FRENCH','accepted','fr');$this->annotation($plan,'HIDDEN-STALE','accepted','en',true);
        $doc=$this->document($plan);$this->annotation($doc,'DOCUMENT-EXPLANATION');
        $gp=$this->document($plan,'gp_progress_letter');$other=$this->document($this->plan($this->otherPatient()));
        $u=$this->activate();$this->identity($u);
        $this->get('/en/patient/plans/'.$plan->public_id)->assertOk()->assertSee('CURRENT-EXPLANATION')->assertDontSee('HIDDEN-');
        $url='/en/patient/documents/'.$doc->public_id;
        $this->get($url)->assertOk()->assertSee('DOCUMENT-EXPLANATION')->assertDontSee('PRIVATE-');
        $this->get('/en/patient/documents/'.$other->public_id)->assertNotFound();$this->get('/en/patient/documents/'.$gp->public_id)->assertNotFound();
        $doc->forceFill(['status'=>'draft'])->save();$this->get($url)->assertNotFound();$doc->forceFill(['status'=>'approved','patient_copy'=>false])->save();$this->get($url)->assertNotFound();
        foreach(['referral_response','progress_note'] as $type){$gp->forceFill(['document_type'=>$type])->save();$this->get('/en/patient/documents/'.$gp->public_id)->assertNotFound();}
    }

    public function test_patient_account_password_and_csrf_keep_normal_security_contract()
    {
        $u=$this->activate();$this->identity($u);
        $this->put('/en/patient/account',['name'=>'Fictional display name','locale'=>'fr','email'=>'ignored@example.test'])->assertRedirect('/fr/patient/account');
        $this->assertSame($this->patient->email,$u->fresh()->email);$this->assertNotSame('Fictional display name',$this->patient->fresh()->full_name);
        $this->put('/en/patient/account/password',['current_password'=>'wrong','password'=>'Another-Portal-2026!','password_confirmation'=>'Another-Portal-2026!'])->assertSessionHasErrors('current_password');
        $this->put('/en/patient/account/password',['current_password'=>self::PASSWORD,'password'=>'Another-Portal-2026!','password_confirmation'=>'Another-Portal-2026!'])->assertRedirect();
        $this->assertTrue(Hash::check('Another-Portal-2026!',$u->fresh()->password));$this->get('/en/patient')->assertOk();
        $this->productionConfiguration();$this->post('/en/patient/logout')->assertStatus(419);
    }

    public function test_activation_validation_rate_limit_and_unique_patient_link()
    {
        $token=$this->invite();$this->guest();
        for($i=0;$i<6;$i++)$this->post('/en/patient/activate/'.$token,['password'=>'short','password_confirmation'=>'different'])->assertSessionHasErrors('password');
        $this->post('/en/patient/activate/'.$token,['password'=>self::PASSWORD,'password_confirmation'=>self::PASSWORD])->assertStatus(429);
        $this->assertNull($this->patient->fresh()->user_id);$this->assertSame('pending',PatientPortalInvitation::first()->status);
    }

    public function test_invitation_composite_foreign_key_rejects_cross_practice_and_user_link_is_unique()
    {
        $u=$this->activate();$p=$this->otherPatient();
        try {DB::transaction(fn()=> $p->forceFill(['user_id'=>$u->id])->save());$this->fail('Expected unique constraint');}catch(\Illuminate\Database\QueryException){$this->assertNull($p->fresh()->user_id);}
        $other=Practice::create(['name'=>'Other FK fixture','slug'=>Str::uuid(),'status'=>'active','default_locale'=>'en','timezone'=>'Europe/Paris']);
        $this->expectException(\Illuminate\Database\QueryException::class);
        PatientPortalInvitation::create(['practice_id'=>$other->id,'patient_id'=>$this->patient->id,'email'=>'fictional@example.test','token_hash'=>hash('sha256','fictional-unique'),'expires_at'=>now()->addHour(),'created_by_user_id'=>$this->owner->id]);
    }

    public function test_staff_portal_management_cross_practice_is_denied_and_admin_without_clinical_profile_is_allowed()
    {
        $p=$this->otherPatient(); $other=Practice::create(['name'=>'Fictional other','slug'=>Str::uuid(),'status'=>'active','default_locale'=>'en','timezone'=>'Europe/Paris']);
        $p->practice_id=$other->id;$p->save();
        $this->get($this->access($p))->assertNotFound(); $this->put($this->access($p),['action'=>'revoke'])->assertNotFound();
        $admin=User::create(['name'=>'Fictional admin','email'=>'portal.admin@example.test','password'=>self::PASSWORD]);
        PracticeMembership::unguarded(fn()=>PracticeMembership::create(['practice_id'=>$this->patient->practice_id,'user_id'=>$admin->id,'role'=>'admin','status'=>'active']));
        $this->identity($admin); $this->get($this->access())->assertOk();
        $this->post($this->access().'/invitations',['email'=>$this->patient->email,'email_confirmation'=>$this->patient->email])->assertOk()->assertSee('Patient invitation link');
    }
    public function test_checkin_validation_logs_never_include_patient_comments()
    {
        $plan=$this->plan($this->patient);$u=$this->activate();$this->identity($u);
        $logs=[];\Illuminate\Support\Facades\Log::listen(function($event)use(&$logs){$logs[]=[$event->message,$event->context];});
        $data=$this->checkins($plan);$data['daily']=['status'=>'invalid','note'=>'SENTINEL-HEALTH-COMMENT'];
        $this->postJson('/en/patient/plans/'.$plan->public_id.'/check-ins',$data)->assertUnprocessable();
        $this->assertStringNotContainsString('SENTINEL',json_encode($logs));
        $this->assertDatabaseCount('daily_check_ins',0);
    }
    public function test_invitation_hash_pruning_minimizes_only_old_unusable_tokens()
    {
        $old=$this->invite();$live=$this->invite();$row=PatientPortalInvitation::where('token_hash',hash('sha256',$old))->firstOrFail();
        DB::table('patient_portal_invitations')->where('id',$row->id)->update(['updated_at'=>now()->subDays(40)]);
        $this->artisan('security:prune-invitation-hashes --dry-run')->assertSuccessful();$this->assertNotNull($row->fresh()->token_hash);
        $this->artisan('security:prune-invitation-hashes')->assertSuccessful();$this->assertNull($row->fresh()->token_hash);$this->assertDatabaseCount('patient_portal_invitations',2);
        $this->assertSame(hash('sha256',$live),app(PortalAccessStore::class)->invitation($live)->token_hash);
    }
}
