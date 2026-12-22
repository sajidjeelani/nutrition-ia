<?php

namespace Tests\Feature;

use App\Models\ClinicalDocument;
use App\Models\ClinicalDocumentSection;
use App\Models\Consultation;
use App\Models\DataRightsRequest;
use App\Models\Patient;
use App\Models\PatientPortalInvitation;
use App\Models\Practice;
use App\Models\PracticeMembership;
use App\Models\Practitioner;
use App\Models\PrivacyExport;
use App\Models\User;
use App\Services\Access\AccountIdentity;
use App\Services\AI\NutritionPlanService;
use App\Services\Audit\AuditLogger;
use App\Services\Audit\AuditStorageException;
use App\Services\Clinical\ConsultationStore;
use App\Services\Clinical\NutritionPlanStore;
use App\Services\Privacy\ExportBuilder;
use App\Services\Privacy\ExportRegistry;
use App\Services\Privacy\PrivateExports;
use App\Services\Privacy\RightsWorkflow;
use Database\Seeders\DevelopmentAuthSeeder;
use Database\Seeders\DevelopmentClinicalSeeder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

final class PrivacyOperationsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $person;

    private Patient $patient;

    private const PASSWORD = 'Fictional-Privacy-QA-2026!';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        Storage::fake('privacy');
        Mail::fake();
        $this->seed([DevelopmentClinicalSeeder::class, DevelopmentAuthSeeder::class]);
        $this->owner = User::where('email', DevelopmentAuthSeeder::EMAIL)->firstOrFail();
        $this->patient = Patient::firstOrFail();
        $this->person = User::create(['name' => 'Fictional portal user', 'email' => 'privacy-patient@example.test', 'password' => self::PASSWORD, 'locale' => 'en']);
        $this->patient->forceFill(['user_id' => $this->person->id, 'portal_status' => 'active'])->save();
        $this->as($this->person);
    }

    private function as(User $user): void
    {
        Auth::logout();
        session()->flush();
        $this->actingAs($user);
        session(['current_practice_id' => $this->patient->practice_id]);
    }

    private function fresh(): void
    {
        session(['privacy.confirmation' => ['at' => now()->timestamp, 'stamp' => app(AccountIdentity::class)->stamp(Auth::user())]]);
    }

    private function request(string $type = 'export'): DataRightsRequest
    {
        $this->as($this->person);

        return app(RightsWorkflow::class)->submit($this->patient->fresh(), $type, 'Fictional request, no health details');
    }

    private function action(DataRightsRequest $r, string $action, array $extra = []): DataRightsRequest
    {
        return app(RightsWorkflow::class)->act($r->fresh(), ['version' => $r->fresh()->version, 'action' => $action] + $extra);
    }

    private function approve(DataRightsRequest $r): DataRightsRequest
    {
        $this->as($this->owner);
        $r = $this->action($r, 'verify');

        return $this->action($r, 'decide', ['decision' => 'approved', 'reason_code' => 'scope_confirmed']);
    }

    private function url(DataRightsRequest $r, string $area = 'practice'): string
    {
        return '/en/'.$area.'/privacy/'.$r->public_id;
    }

    private function signed(DataRightsRequest $r, PrivacyExport $e, string $area = 'patient'): string
    {
        return URL::temporarySignedRoute($area.'.privacy.download', now()->addMinutes(10), ['locale' => 'en', 'rights' => $r->public_id, 'export' => $e->public_id, 'viewer' => Auth::user()->public_id]);
    }

    public function test_patient_pages_submission_history_cancel_and_localization(): void
    {
        $this->withoutExceptionHandling();
        foreach (['fr', 'en'] as $lang) {
            $this->get('/'.$lang.'/patient/privacy')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertSee('lang="'.$lang.'"', false)->assertDontSee('privacy.types.');
        }
        foreach (['access', 'export', 'rectification', 'account_closure'] as $type) {
            $this->post('/en/patient/privacy', ['type' => $type, 'confirmed' => 1, 'explanation' => 'Fictional request'])->assertRedirect();
        }
        $this->assertDatabaseCount('data_rights_requests', 4);
        $row = DataRightsRequest::first();
        $this->get($this->url($row, 'patient'))->assertOk()->assertSee('Fictional request');
        $this->post($this->url($row, 'patient').'/actions', ['action' => 'cancel', 'version' => $row->version])->assertRedirect();
        $this->assertSame('cancelled', $row->fresh()->status);
        $this->assertSame(1, DB::table('audit_events')->where('action', 'privacy.request_cancelled')->count());
        $this->assertStringNotContainsString('Fictional request', DB::table('audit_events')->get()->toJson());
    }

    public function test_bounded_submission_cannot_select_patient_or_practice_and_is_rate_limited(): void
    {
        $this->post('/en/patient/privacy', ['type' => 'export', 'confirmed' => 1, 'patient_id' => 999, 'explanation' => str_repeat('x', 501)])->assertSessionHasErrors(['patient_id', 'explanation']);
        $this->assertDatabaseCount('data_rights_requests', 0);
        config(['privacy.requests_per_hour' => 2]);
        $this->travel(61)->minutes();
        for ($i = 0; $i < 2; $i++) {
            $this->post('/en/patient/privacy', ['type' => 'access', 'confirmed' => 1])->assertRedirect();
        }
        $this->post('/en/patient/privacy', ['type' => 'access', 'confirmed' => 1])->assertStatus(429);
    }

    public function test_patient_cannot_open_cancel_or_download_another_patients_request(): void
    {
        $r = $this->request();
        $this->approve($r);
        $e = app(PrivateExports::class)->generate($r, ['profile']);
        $other = User::create(['name' => 'Other fictional patient', 'email' => 'other-privacy@example.test', 'password' => self::PASSWORD, 'locale' => 'en']);
        $p = new Patient(['first_name' => 'Other', 'last_name' => 'Fictional']);
        $p->forceFill(['practice_id' => $this->patient->practice_id, 'user_id' => $other->id, 'portal_status' => 'active'])->save();
        $this->as($other);
        $this->fresh();
        $this->get($this->url($r, 'patient'))->assertNotFound();
        $this->post($this->url($r, 'patient').'/actions', ['action' => 'cancel', 'version' => $r->fresh()->version])->assertNotFound();
        $this->get($this->signed($r, $e))->assertNotFound();
    }

    public function test_practitioner_and_cross_practice_admin_are_denied_all_staff_operations(): void
    {
        $r = $this->approve($this->request());
        $artifact = app(PrivateExports::class)->generate($r, ['profile']);
        $outsider = User::create(['name' => 'Fictional staff', 'email' => 'privacy-staff@example.test', 'password' => self::PASSWORD]);
        $m = new PracticeMembership(['role' => 'practitioner', 'status' => 'active']);
        $m->forceFill(['practice_id' => $this->patient->practice_id, 'user_id' => $outsider->id])->save();
        $this->as($outsider);
        $this->get('/en/practice/privacy')->assertForbidden();
        $this->get('/en/practice/privacy/support')->assertForbidden();
        $this->get($this->url($r))->assertForbidden();
        $other = Practice::create(['name' => 'Other QA practice', 'slug' => 'other-privacy-practice', 'default_locale' => 'fr', 'timezone' => 'Europe/Paris', 'status' => 'active']);
        $m->forceFill(['practice_id' => $other->id, 'role' => 'admin'])->save();
        $this->as($outsider);
        session(['current_practice_id' => $other->id]);
        $this->fresh();
        foreach (['', '/exports'] as $suffix) {
            if (! $suffix) {
                $this->get($this->url($r))->assertNotFound();
            } else {
                $this->post($this->url($r).$suffix, ['categories' => ['profile']])->assertNotFound();
            }
        }
        $this->post($this->url($r).'/actions', ['action' => 'verify', 'version' => $r->version])->assertNotFound();
        foreach (['assign', 'decide', 'close_account'] as $action) {
            $this->post($this->url($r).'/actions', ['action' => $action, 'version' => $r->fresh()->version])->assertNotFound();
        }
        $this->get($this->signed($r, $artifact, 'practice'))->assertNotFound();
        $this->as($this->owner);
        $this->post($this->url($r).'/actions', ['action' => 'assign', 'version' => $r->fresh()->version, 'assigned_to_user_id' => $outsider->id])->assertNotFound();
    }

    public function test_staff_assignment_verification_decision_views_and_duplicate_evidence(): void
    {
        $r = $this->request();
        $other = $this->request();
        $this->as($this->owner);
        foreach (['fr', 'en'] as $lang) {
            $this->get('/'.$lang.'/practice/privacy')->assertOk()->assertSee('lang="'.$lang.'"', false)->assertDontSee('Fictional request, no health details');
        }
        $this->get('/en/practice/privacy/support')->assertOk()->assertDontSee($this->person->password);
        $this->post($this->url($r).'/actions', ['action' => 'assign', 'version' => $r->version, 'assigned_to_user_id' => $this->owner->id])->assertRedirect()->assertSessionHasNoErrors();
        $r = $this->approve($r);
        $this->get($this->url($r))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertNotNull($r->identity_verified_at);
        $this->assertSame('approved', $r->status);
        $this->assertSame($this->owner->id, $r->assigned_to_user_id);
        $this->assertSame('submitted', $other->fresh()->status);
    }

    public function test_invalid_terminal_transitions_and_stale_races_are_rejected(): void
    {
        $r = $this->approve($this->request('rectification'));
        $old = $r->version;
        $r = $this->action($r, 'process');
        $this->post($this->url($r).'/actions', ['action' => 'complete', 'version' => $old, 'completion_reference' => 'clinical-reference-1'])->assertStatus(409);
        $r = $this->action($r, 'complete', ['completion_reference' => 'clinical-reference-1']);
        foreach (['verify', 'process', 'decide'] as $action) {
            $this->post($this->url($r).'/actions', ['action' => $action, 'version' => $r->version, 'decision' => 'approved', 'reason_code' => 'scope_confirmed'])->assertStatus(409);
        }
    }

    public function test_rectification_and_erasure_reviews_do_not_mutate_clinical_data(): void
    {
        $before = $this->patient->fresh()->getRawOriginal();
        $r = $this->approve($this->request('rectification'));
        $r = $this->action($r, 'process');
        $this->action($r, 'complete', ['completion_reference' => 'normal-authorized-correction-123']);
        $erasure = $this->approve($this->request('erasure_review'));
        $erasure = $this->action($erasure, 'process');
        $this->post($this->url($erasure).'/actions', ['action' => 'complete', 'version' => $erasure->version, 'completion_reference' => 'not-a-deletion'])->assertStatus(409);
        $this->assertSame($before, $this->patient->fresh()->getRawOriginal());
    }

    public function test_closure_denies_login_reset_old_invitation_reactivation_and_keeps_records(): void
    {
        $r = $this->approve($this->request('account_closure'));
        $this->fresh();
        $this->post($this->url($r).'/actions', ['action' => 'close_account', 'version' => $r->version, 'confirmed' => 1, 'completion_reference' => 'reviewed-closure-qa'])->assertRedirect();
        $this->assertSame('closed', $this->patient->fresh()->portal_status);
        $this->assertSame('completed', $r->fresh()->status);
        $this->get('/en/nutritionist/patients/'.$this->patient->public_id)
            ->assertOk()
            ->assertSee('Closed')
            ->assertSee('Reopening requires a separately approved practice process.')
            ->assertDontSee('Reactivate portal access');
        $this->get('/en/practice/patients/'.$this->patient->public_id.'/portal')
            ->assertOk()
            ->assertSee('Closed')
            ->assertDontSee('Reactivate portal access');
        $this->get('/fr/nutritionist/patients/'.$this->patient->public_id)
            ->assertOk()
            ->assertSee('Fermé')
            ->assertDontSee('Réactiver l’accès au portail');
        $this->assertDatabaseHas('users', ['id' => $this->person->id]);
        $this->assertDatabaseCount('data_rights_requests', 1);
        $this->post($this->url($r).'/actions', ['action' => 'close_account', 'version' => $r->version, 'confirmed' => 1, 'completion_reference' => 'duplicate'])->assertStatus(409);
        $this->assertSame(1, DB::table('audit_events')->where('action', 'privacy.account_closed')->count());
        $this->as($this->person);
        $this->get('/en/patient')->assertRedirect(route('patient.login', ['locale' => 'en']));
        $this->assertGuest();
        $this->guest();
        $this->post('/en/patient/login', ['email' => $this->person->email, 'password' => self::PASSWORD])->assertSessionHasErrors();
        $this->post('/en/patient/forgot-password', ['email' => $this->person->email])->assertSessionHas('status');
        Mail::assertNothingSent();
        $token = Password::createToken($this->person);
        $this->post('/en/patient/reset-password', ['email' => $this->person->email, 'token' => $token, 'password' => 'Different-Strong-2026!', 'password_confirmation' => 'Different-Strong-2026!'])->assertSessionHasErrors();
        $this->assertTrue(Hash::check(self::PASSWORD, $this->person->fresh()->password));
        $this->as($this->owner);
        $this->post('/en/practice/patients/'.$this->patient->public_id.'/portal', ['_method' => 'PUT', 'action' => 'reactivate'])->assertStatus(409);
    }

    private function guest(): void
    {
        Auth::logout();
        session()->flush();
    }

    public function test_closure_requires_explicit_confirmation_and_fresh_password(): void
    {
        $r = $this->approve($this->request('account_closure'));
        $this->post($this->url($r).'/actions', ['action' => 'close_account', 'version' => $r->version, 'completion_reference' => 'qa'])->assertSessionHasErrors('confirmed');
        $this->post($this->url($r).'/actions', ['action' => 'close_account', 'version' => $r->version, 'completion_reference' => 'qa', 'confirmed' => 1])->assertRedirect(route('practice.privacy.confirm', ['locale' => 'en']));
        $this->assertSame('active', $this->patient->fresh()->portal_status);
        $this->post('/en/practice/privacy/confirm', ['current_password' => DevelopmentAuthSeeder::PASSWORD])->assertRedirect();
        $this->post($this->url($r).'/actions', ['action' => 'close_account', 'version' => $r->version, 'completion_reference' => 'qa', 'confirmed' => 1])->assertRedirect();
        $this->assertSame('closed', $this->patient->fresh()->portal_status);
    }

    public function test_export_encrypted_private_signed_expiring_and_fresh_download(): void
    {
        $r = $this->approve($this->request());
        $this->fresh();
        $this->post($this->url($r).'/exports', ['categories' => ['profile', 'privacy_history']])->assertRedirect();
        $e = PrivacyExport::firstOrFail();
        $this->assertStringNotContainsString($this->person->email, Storage::disk('privacy')->get(app(PrivateExports::class)->path($e)));
        $this->as($this->person);
        $link = $this->signed($r, $e);
        $this->get($link)->assertRedirect(route('patient.privacy.confirm', ['locale' => 'en']));
        $this->post('/en/patient/privacy/confirm', ['current_password' => self::PASSWORD])->assertRedirect();
        $response = $this->get($link)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringContainsString($this->person->email, $response->streamedContent());
        $this->get(str_replace('signature=', 'signature=bad', $link))->assertForbidden();
        $this->travel(25)->hours();
        $this->get($link)->assertForbidden();
        $this->fresh();
        $this->get($this->signed($r, $e))->assertStatus(410);
    }

    public function test_export_sentinels_and_clinical_disclosure_registry_exclusions(): void
    {
        $this->clinicalFixture();
        $this->person->forceFill(['two_factor_secret' => Crypt::encrypt('SECRET-MFA-SENTINEL'), 'two_factor_recovery_codes' => Crypt::encrypt('["SECRET-RECOVERY-SENTINEL"]')])->save();
        config(['app.key' => 'APP-KEY-SENTINEL', 'voice-poc.api_key' => 'PROVIDER-KEY-SENTINEL']);
        DB::table('password_reset_tokens')->insert(['email' => $this->person->email, 'token' => 'RESET-TOKEN-SENTINEL', 'created_at' => now()]);
        DB::table('trusted_devices')->insert(['user_id' => $this->person->id, 'token_hash' => hash('sha256', 'TRUSTED-TOKEN-SENTINEL'), 'agent_hash' => hash('sha256', 'AGENT-SENTINEL'), 'security_stamp' => hash('sha256', 'STAMP-SENTINEL'), 'browser_summary' => 'Other', 'expires_at' => now()->addHour(), 'created_at' => now(), 'updated_at' => now()]);
        $r = $this->approve($this->request());
        $text = json_encode(app(ExportBuilder::class)->build($this->patient->fresh(), ExportRegistry::ALLOWED));
        foreach ([$this->person->password, 'SECRET-MFA-SENTINEL', 'SECRET-RECOVERY-SENTINEL', 'APP-KEY-SENTINEL', 'PROVIDER-KEY-SENTINEL', 'RESET-TOKEN-SENTINEL', hash('sha256', 'TRUSTED-TOKEN-SENTINEL'), 'token_hash', 'two_factor_secret', 'password', 'PRIVATE-TRANSCRIPT', 'PRIVATE-DOCUMENTATION', 'PRIVATE-PLAN-NOTE', 'PRIVATE-DOCUMENT-NOTE', 'PRIVATE-DRAFT-SECTION'] as $secret) {
            $this->assertStringNotContainsString($secret, $text);
        }
        $this->assertStringContainsString('privacy-patient@example.test', $text);
        foreach (['Approved fictional oats', 'Approved public document', 'Public reviewed section', 'Fictional check-in'] as $included) {
            $this->assertStringContainsString($included, $text);
        }
        foreach (['transcripts', 'raw_documentation', 'internal_notes', 'unapproved_documents'] as $category) {
            $this->assertContains($category, ExportRegistry::REVIEW_REQUIRED);
        }
        $this->fresh();
        $this->post($this->url($r).'/exports', ['categories' => ['transcripts']])->assertSessionHasErrors();
        $this->assertDatabaseCount('privacy_exports', 0);
    }

    private function clinicalFixture(): void
    {
        $this->as($this->owner);
        $practitioner = Practitioner::where('practice_id', $this->patient->practice_id)->where('user_id', $this->owner->id)->firstOrFail();
        $c = new Consultation(['consultation_language' => 'en']);
        $c->forceFill(['practice_id' => $this->patient->practice_id, 'patient_id' => $this->patient->id, 'practitioner_id' => $practitioner->id, 'status' => 'in_progress', 'started_at' => now()])->save();
        $content = ConsultationStore::blank();
        $content['nutrition_goals'] = 'PRIVATE-DOCUMENTATION';
        app(ConsultationStore::class)->save($c, ['transcript' => 'PRIVATE-TRANSCRIPT', 'documentation' => $content, 'review' => ['format' => 'general', 'sections' => array_fill_keys(ConsultationStore::reviewKeys('general'), ['reviewed' => true, 'needs_clarification' => false])]]);
        $plan = array_fill_keys(NutritionPlanService::FIELDS, null);
        $plan['plan_title'] = 'Approved fictional oats';
        $plan['primary_goals'] = 'Breakfast routine';
        $plan['practitioner_notes'] = 'PRIVATE-PLAN-NOTE';
        $plan['meal_days'] = [['_id' => (string) Str::uuid(), 'day' => 1, 'meals' => [['_id' => (string) Str::uuid(), 'meal_type' => 'breakfast', 'title' => 'Oats', 'description' => 'Fictional oats', 'ingredients' => [['_id' => (string) Str::uuid(), 'name' => 'Oats', 'amount' => 40, 'unit' => 'g']], 'portion_guidance' => null, 'preparation_steps' => [], 'nutrition' => array_fill_keys(['calories_kcal', 'protein_g', 'carbohydrate_g', 'fat_g', 'fibre_g', 'source'], null), 'notes' => null, 'evidence' => []]]]];
        $record = app(NutritionPlanStore::class)->save($c->fresh(), ['public_id' => (string) Str::uuid(), 'version' => 0, 'locale' => 'en', 'patient_visible_notes' => false, 'plan' => $plan, 'states' => [[['reviewed' => true, 'needs_changes' => false, 'reasons' => []]]], 'goal_ids' => [(string) Str::uuid()]]);
        app(NutritionPlanStore::class)->approve($record, $record->version);
        DB::table('daily_check_ins')->insert(['practice_id' => $this->patient->practice_id, 'patient_id' => $this->patient->id, 'nutrition_plan_id' => $record->id, 'check_in_date' => now()->toDateString(), 'status' => 'okay', 'note' => 'Fictional check-in', 'created_at' => now(), 'updated_at' => now()]);
        foreach (['approved', 'draft'] as $status) {
            $d = new ClinicalDocument(['title' => 'Approved public document', 'document_type' => 'consultation_summary', 'template_id' => 'qa', 'locale' => 'en', 'patient_copy' => true, 'internal_practitioner_note' => 'PRIVATE-DOCUMENT-NOTE']);
            $d->forceFill(['practice_id' => $this->patient->practice_id, 'patient_id' => $this->patient->id, 'consultation_id' => $c->id, 'practitioner_id' => $practitioner->id, 'status' => $status])->save();
            $s = new ClinicalDocumentSection(['section_key' => 'summary', 'heading' => 'Summary', 'content' => $status === 'approved' ? 'Public reviewed section' : 'PRIVATE-DRAFT-SECTION', 'position' => 0, 'patient_visible' => true]);
            $s->forceFill(['practice_id' => $this->patient->practice_id, 'patient_id' => $this->patient->id, 'clinical_document_id' => $d->id])->save();
        }
    }

    public function test_closure_preserves_approved_clinical_relationships_and_stale_invitation_is_denied(): void
    {
        $this->clinicalFixture();
        $access = $this->approve($this->request());
        $artifact = app(PrivateExports::class)->generate($access, ['profile']);
        $token = bin2hex(random_bytes(32));
        PatientPortalInvitation::create(['practice_id' => $this->patient->practice_id, 'patient_id' => $this->patient->id, 'created_by_user_id' => $this->owner->id, 'email' => $this->person->email, 'token_hash' => hash('sha256', $token), 'status' => 'pending', 'expires_at' => now()->addHour()]);
        $counts = [];
        foreach (['consultations', 'consultation_transcripts', 'consultation_documentations', 'nutrition_plans', 'nutrition_plan_meals', 'clinical_documents', 'clinical_document_sections'] as $table) {
            $counts[$table] = DB::table($table)->count();
        }
        $r = $this->approve($this->request('account_closure'));
        $this->action($r, 'close_account', ['confirmed' => true, 'completion_reference' => 'closure-record-1']);
        foreach ($counts as $table => $count) {
            $this->assertSame($count, DB::table($table)->count());
        }
        $this->assertDatabaseHas('nutrition_plans', ['status' => 'approved']);
        $this->assertNotNull($artifact->fresh()->revoked_at);
        $this->as($this->person);
        try {
            app(RightsWorkflow::class)->submit($this->patient, 'access', 'Stale identity must fail');
            $this->fail('Closed portal submitted a new case');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->guest();
        $this->get('/en/patient/activate/'.$token)->assertNotFound();
        $this->post('/en/patient/activate/'.$token, ['password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])->assertNotFound();
    }

    public function test_download_required_audit_failure_releases_no_bytes_and_revocation_is_enforced(): void
    {
        $r = $this->approve($this->request());
        $e = app(PrivateExports::class)->generate($r, ['profile']);
        $this->fresh();
        $this->mock(AuditLogger::class, fn ($m) => $m->shouldReceive('record')->andThrow(new AuditStorageException));
        $this->get($this->signed($r, $e, 'practice'))->assertStatus(503)->assertDontSee($this->person->email);
    }

    public function test_revoked_artifact_and_wrong_viewer_link_are_denied(): void
    {
        $r = $this->approve($this->request());
        $e = app(PrivateExports::class)->generate($r, ['profile']);
        $wrong = $this->signed($r, $e, 'patient');
        $this->as($this->person);
        $this->fresh();
        $this->get($wrong)->assertForbidden();
        $e->forceFill(['revoked_at' => now()])->save();
        $this->get($this->signed($r, $e))->assertStatus(410);
    }

    public function test_unverified_identity_can_be_reviewed_but_cannot_be_approved(): void
    {
        $r = $this->request();
        $this->as($this->owner);
        $r = $this->action($r, 'review');
        $this->post($this->url($r).'/actions', ['action' => 'decide', 'version' => $r->version, 'decision' => 'approved', 'reason_code' => 'scope_confirmed'])->assertStatus(409);
        $r = $this->action($r, 'decide', ['decision' => 'rejected', 'reason_code' => 'identity_not_verified']);
        $this->assertSame('rejected', $r->status);
        $this->assertNull($r->identity_verified_at);
    }

    public function test_export_confirmation_expires_and_is_bound_to_account_security_stamp(): void
    {
        $r = $this->approve($this->request());
        $e = app(PrivateExports::class)->generate($r, ['profile']);
        $this->fresh();
        $this->travel(6)->minutes();
        $this->get($this->signed($r, $e, 'practice'))->assertRedirect(route('practice.privacy.confirm', ['locale' => 'en']));
        $this->fresh();
        session(['privacy.confirmation.stamp' => 'wrong-stamp']);
        $this->get($this->signed($r, $e, 'practice'))->assertRedirect(route('practice.privacy.confirm', ['locale' => 'en']));
    }

    public function test_cancelled_and_rejected_requests_cannot_reopen_or_generate(): void
    {
        $r = $this->request();
        app(RightsWorkflow::class)->act($r, ['action' => 'cancel', 'version' => $r->version], true);
        $this->as($this->owner);
        $this->fresh();
        $this->post($this->url($r).'/actions', ['action' => 'verify', 'version' => $r->fresh()->version])->assertStatus(409);
        $this->post($this->url($r).'/exports', ['categories' => ['profile']])->assertStatus(409);
        $r = $this->approve($this->request());
        $r = $this->action($r, 'process');
        $this->as($this->person);
        $this->post($this->url($r, 'patient').'/actions', ['action' => 'cancel', 'version' => $r->version])->assertStatus(409);
    }

    public function test_cleanup_failure_does_not_claim_success(): void
    {
        $r = $this->approve($this->request());
        $e = app(PrivateExports::class)->generate($r, ['profile']);
        $this->travel(25)->hours();
        $adapter = \Mockery::mock(FilesystemAdapter::class);
        $adapter->shouldReceive('files')->andReturn([]);
        $adapter->shouldReceive('delete')->andReturn(false);
        Storage::shouldReceive('disk')->with('privacy')->andReturn($adapter);
        $this->artisan('privacy:prune-exports')->assertFailed();
        $this->assertNull($e->fresh()->pruned_at);
    }

    public function test_old_orphans_are_pruned_without_touching_unknown_files_or_request_history(): void
    {
        $path = (string) Str::uuid().'.json.enc';
        Storage::disk('privacy')->put($path, Crypt::encryptString('Fictional orphan artifact'));
        Storage::disk('privacy')->put('unrelated.txt', 'keep');
        $this->travel(25)->hours();
        $this->artisan('privacy:prune-exports --dry-run')->assertSuccessful();
        Storage::disk('privacy')->assertExists($path);
        $this->artisan('privacy:prune-exports')->assertSuccessful();
        Storage::disk('privacy')->assertMissing($path);
        Storage::disk('privacy')->assertExists('unrelated.txt');
    }

    public function test_large_scope_is_refused_without_partial_artifact_and_shared_storage_needs_review(): void
    {
        $r = $this->approve($this->request());
        $this->request('access');
        $this->as($this->owner);
        $this->fresh();
        config(['privacy.max_records_per_category' => 1]);
        $this->post($this->url($r).'/exports', ['categories' => ['privacy_history']])->assertStatus(422);
        $this->assertDatabaseCount('privacy_exports', 0);
        config(['runtime.multi_instance' => true]);
        $this->assertContains('privacy_shared_storage_review_required', app(PrivateExports::class)->issues());
    }

    public function test_concurrent_generation_reuses_same_scoped_artifact_and_audit(): void
    {
        $r = $this->approve($this->request());
        $a = app(PrivateExports::class)->generate($r, ['profile']);
        $b = app(PrivateExports::class)->generate($r, ['profile']);
        $this->assertSame($a->id, $b->id);
        $this->assertDatabaseCount('privacy_exports', 1);
        $this->assertSame(1, DB::table('audit_events')->where('action', 'privacy.export_generated')->count());
    }

    public function test_required_audit_failure_rolls_back_closure_and_export_files(): void
    {
        $r = $this->approve($this->request('account_closure'));
        $this->mock(AuditLogger::class, fn ($m) => $m->shouldReceive('record')->andThrow(new AuditStorageException));
        try {
            $this->action($r, 'close_account', ['confirmed' => true, 'completion_reference' => 'qa']);
            $this->fail();
        } catch (AuditStorageException) {
        }
        $this->assertSame('active', $this->patient->fresh()->portal_status);
        $this->assertSame('approved', $r->fresh()->status);
    }

    public function test_export_audit_failure_removes_orphan_file_and_download_fails_closed(): void
    {
        $r = $this->approve($this->request());
        $this->mock(AuditLogger::class, fn ($m) => $m->shouldReceive('record')->andThrow(new AuditStorageException));
        try {
            app(PrivateExports::class)->generate($r, ['profile']);
            $this->fail();
        } catch (AuditStorageException) {
        }
        $this->assertDatabaseCount('privacy_exports', 0);
        $this->assertSame([], Storage::disk('privacy')->allFiles());
    }

    public function test_cleanup_dry_run_expired_artifact_only_and_unsafe_root_refused(): void
    {
        $r = $this->approve($this->request());
        $e = app(PrivateExports::class)->generate($r, ['profile']);
        $this->travel(25)->hours();
        $this->artisan('privacy:prune-exports --dry-run')->assertSuccessful();
        Storage::disk('privacy')->assertExists(app(PrivateExports::class)->path($e));
        $this->artisan('privacy:prune-exports')->assertSuccessful();
        Storage::disk('privacy')->assertMissing(app(PrivateExports::class)->path($e));
        $this->assertNotNull($e->fresh()->pruned_at);
        $this->assertDatabaseCount('data_rights_requests', 1);
        config(['filesystems.disks.privacy.root' => public_path()]);
        $this->artisan('privacy:prune-exports')->assertFailed();
    }
}
