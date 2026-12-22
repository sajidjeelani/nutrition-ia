<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\ConsultationTranscript;
use App\Models\Patient;
use App\Models\Practitioner;
use App\Services\Clinical\ConsultationStore;
use App\Services\Clinical\CurrentPractitioner;
use Database\Seeders\DevelopmentClinicalSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClinicalPersistenceTest extends TestCase
{
    use RefreshDatabase;

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->seed(DevelopmentClinicalSeeder::class);
        $this->seed(\Database\Seeders\DevelopmentAuthSeeder::class);
        $this->actingAs(\App\Models\User::where('email',\Database\Seeders\DevelopmentAuthSeeder::EMAIL)->firstOrFail());
        $this->patient = app(CurrentPractitioner::class)->patients()->firstOrFail();
    }

    private function url(string $suffix = ''): string
    {
        return '/en/nutritionist'.$suffix;
    }

    private function start(): Consultation
    {
        $this->post($this->url('/patients/'.$this->patient->public_id.'/consultations'), ['reason_for_visit' => 'Fictional visit', 'consultation_language' => 'en'])->assertRedirect();

        return Consultation::latest('id')->firstOrFail();
    }

    private function payload(string $format = 'general'): array
    {
        $content = ConsultationStore::blank();
        if ($format === 'general') {
            $content['consultation_summary'] = 'Fictional summary';
            $content['follow_up'] = 'Review food diary';
        } else {
            $content[$format][array_key_first($content[$format])] = 'Fictional reviewed section';
        }

        return ['transcript' => 'Fictional conversation about a food diary.', 'documentation' => $content, 'review' => ['format' => $format, 'sections' => array_fill_keys(ConsultationStore::reviewKeys($format), ['reviewed' => true, 'needs_clarification' => false])]];
    }

    public function test_patient_crud_search_sort_filters_archive_and_locales(): void
    {
        $payload = ['first_name' => 'ZoÃƒÂ©', 'last_name' => 'Testonly', 'email' => 'zoe@example.test', 'phone' => '+33000000000', 'date_of_birth' => '1990-01-02', 'preferred_language' => 'en', 'status' => 'active'];
        $this->post($this->url('/patients'), $payload)->assertRedirect();
        $p = Patient::where('email', 'zoe@example.test')->firstOrFail();
        $this->assertSame($this->patient->practice_id, $p->practice_id);
        $this->assertMatchesRegularExpression('/^[0-9A-Z]{26}$/', $p->public_id);
        foreach (['fr', 'en'] as $locale) {
            $this->get('/'.$locale.'/nutritionist/patients?search=Tes&sort=name_desc')->assertOk()->assertSee('Testonly')->assertDontSee('lea.martin@example.test');
            $this->get('/'.$locale.'/nutritionist/patients/'.$p->public_id)->assertOk()->assertSee('zoe@example.test');
            $this->get('/'.$locale.'/nutritionist/patients/'.$p->public_id.'/edit')->assertOk();
        }
        $payload['first_name'] = 'Zoe Updated';
        $this->put($this->url('/patients/'.$p->public_id), $payload)->assertRedirect();
        $this->assertSame('Zoe Updated', $p->fresh()->first_name);
        $c = $this->start();
        $this->post($this->url('/patients/'.$p->public_id.'/archive'))->assertRedirect();
        $this->get($this->url('/patients'))->assertOk()->assertSee('zoe@example.test')->assertSee('value="all" selected', false);
        $this->get($this->url('/patients?status=active'))->assertOk()->assertDontSee('zoe@example.test');
        $this->get($this->url('/patients?status=archived'))->assertOk()->assertSee('zoe@example.test');
        $this->assertNotNull($p->fresh()->archived_at);
        $this->assertDatabaseHas('consultations', ['id' => $c->id]);
    }

    public function test_patient_validation_and_browser_ownership_are_not_trusted(): void
    {
        $this->postJson($this->url('/patients'), ['first_name' => '', 'last_name' => 'x', 'email' => 'bad', 'date_of_birth' => '2999-01-01', 'phone' => str_repeat('x', 36), 'preferred_language' => 'de', 'status' => 'active', 'practice_id' => 999])->assertUnprocessable()->assertJsonValidationErrors(['first_name', 'email', 'date_of_birth', 'phone', 'preferred_language', 'practice_id']);
        $this->assertDatabaseCount('patients', 1);
        $this->get($this->url('/patients?search=%25'))->assertOk()->assertDontSee('lea.martin@example.test');
    }

    public function test_patient_pagination_is_server_side(): void
    {
        Patient::factory()->count(15)->create(['practice_id' => $this->patient->practice_id]);
        $html = $this->get($this->url('/patients'))->assertOk()->getContent();
        $this->assertStringContainsString('page=2', $html);
    }

    public function test_cross_practice_view_update_archive_and_start_are_rejected(): void
    {
        $other = Patient::factory()->create(['email' => 'other@example.test']);
        foreach (['', '/edit', '/consultations/create'] as $suffix) {
            $this->get($this->url('/patients/'.$other->public_id.$suffix))->assertNotFound();
        }
        $this->put($this->url('/patients/'.$other->public_id), ['first_name' => 'No', 'last_name' => 'Change', 'preferred_language' => 'en', 'status' => 'active'])->assertNotFound();
        $this->post($this->url('/patients/'.$other->public_id.'/archive'))->assertNotFound();
        $this->deleteJson($this->url('/patients/'.$other->public_id), ['confirm_delete' => '1'])->assertNotFound();
        $this->post($this->url('/patients/'.$other->public_id.'/consultations'), ['consultation_language' => 'en'])->assertNotFound();
        $this->get($this->url('/patients?status=all'))->assertDontSee('other@example.test');
    }

    public function test_confirmed_patient_deletion_removes_clinical_history_and_portal_access(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $patientUrl = $this->url('/patients/'.$this->patient->public_id);
        $other = Patient::factory()->create(['practice_id' => $this->patient->practice_id]);
        $portal = \App\Models\User::create(['name' => 'Fictional patient', 'email' => 'deletion-fixture@example.test', 'password' => 'fictional-isolated-test']);
        $this->patient->forceFill(['user_id' => $portal->id, 'portal_status' => 'active'])->save();
        $consultation = $this->start();
        $this->postJson($this->url('/consultations/'.$consultation->public_id.'/save'), $this->payload())->assertOk();
        $scope = ['patient_id' => $this->patient->id, 'practice_id' => $this->patient->practice_id];
        $visit = $scope + ['consultation_id' => $consultation->id, 'practitioner_id' => $consultation->practitioner_id];
        $plan = DB::table('nutrition_plans')->insertGetId($visit + ['public_id' => (string) Str::uuid(), 'content' => '{}', 'locale' => 'en']);
        $owner = $scope + ['nutrition_plan_id' => $plan];
        $day = DB::table('nutrition_plan_days')->insertGetId($owner + ['public_id' => (string) Str::uuid(), 'day_number' => 1]);
        $meal = DB::table('nutrition_plan_meals')->insertGetId($owner + [
            'public_id' => (string) Str::uuid(), 'nutrition_plan_day_id' => $day, 'position' => 0, 'content' => '{}', 'review_reasons' => '[]',
        ]);
        $goal = DB::table('nutrition_goals')->insertGetId($owner + ['public_id' => (string) Str::uuid(), 'position' => 0, 'content' => 'Fictional goal']);
        DB::table('nutrition_plan_ingredients')->insert($owner + [
            'public_id' => (string) Str::uuid(), 'nutrition_plan_meal_id' => $meal, 'position' => 0, 'name' => 'Fictional ingredient',
        ]);
        $checkIn = $owner + ['check_in_date' => today()->toDateString(), 'status' => 'okay'];
        DB::table('meal_check_ins')->insert($checkIn + ['nutrition_plan_meal_id' => $meal]);
        DB::table('goal_check_ins')->insert($checkIn + ['nutrition_goal_id' => $goal]);
        DB::table('daily_check_ins')->insert($checkIn);
        DB::table('nutrition_plan_snapshots')->insert($owner + [
            'plan_version' => 1, 'schema_version' => 1, 'engine_version' => 'test', 'approved_at' => now(),
            'approved_by' => $consultation->practitioner_id, 'snapshot_hash' => str_repeat('0', 64), 'payload' => '{}',
        ]);
        $doc = DB::table('clinical_documents')->insertGetId($visit + [
            'public_id' => (string) Str::uuid(), 'template_id' => 'test', 'document_type' => 'test', 'locale' => 'en', 'title' => 'Fictional document',
        ]);
        DB::table('clinical_document_sections')->insert($scope + [
            'public_id' => (string) Str::uuid(), 'clinical_document_id' => $doc, 'section_key' => 'test', 'heading' => 'Fictional section', 'position' => 0,
        ]);
        DB::table('patient_portal_invitations')->insert($scope + [
            'public_id' => (string) Str::uuid(), 'email' => $portal->email, 'created_by_user_id' => auth()->id(), 'expires_at' => now()->addHour(),
        ]);
        app(\App\Services\Audit\AuditLogger::class)->record('patient.view', $this->patient, actor: $portal);

        $this->get($this->url('/patients'))->assertOk()->assertSee($patientUrl.'/edit', false)->assertSee('Permanently delete patient?');
        $this->get('/fr/nutritionist/patients')->assertOk()->assertSee('Supprimer définitivement ce patient ?');
        $this->deleteJson($patientUrl)->assertUnprocessable()->assertJsonValidationErrors('confirm_delete');
        $this->assertDatabaseHas('nutrition_plans', ['id' => $plan]);
        $this->delete($patientUrl, ['confirm_delete' => '1'])->assertRedirect($this->url('/patients'));

        foreach (['consultations', 'nutrition_plans', 'nutrition_plan_days', 'nutrition_plan_meals', 'nutrition_plan_ingredients',
            'nutrition_plan_snapshots', 'nutrition_goals', 'meal_check_ins', 'goal_check_ins', 'daily_check_ins',
            'clinical_documents', 'clinical_document_sections', 'patient_portal_invitations'] as $table) {
            $this->assertDatabaseMissing($table, $scope);
        }
        $this->assertDatabaseMissing('consultation_transcripts', ['consultation_id' => $consultation->id]);
        $this->assertDatabaseMissing('consultation_documentations', ['consultation_id' => $consultation->id]);
        $this->assertDatabaseMissing('patients', ['id' => $this->patient->id]);
        $this->assertDatabaseMissing('users', ['id' => $portal->id]);
        $this->assertDatabaseHas('patients', ['id' => $other->id]);
        $this->assertDatabaseHas('audit_events', ['action' => 'patient.deleted', 'resource_public_id' => $this->patient->public_id, 'patient_id' => null]);
        $this->assertDatabaseHas('audit_events', ['action' => 'patient.view', 'resource_public_id' => $this->patient->public_id, 'actor_user_id' => null]);
        $this->get($patientUrl)->assertNotFound();
    }

    public function test_patient_deletion_denies_non_managers(): void
    {
        $path = $this->url('/patients/'.$this->patient->public_id);
        DB::table('data_rights_requests')->insert([
            'public_id' => (string) Str::uuid(), 'patient_id' => $this->patient->id, 'practice_id' => $this->patient->practice_id, 'type' => 'erasure_review',
        ]);
        auth()->user()->memberships()->where('practice_id', $this->patient->practice_id)->update(['role' => 'practitioner']);
        $this->deleteJson($path, ['confirm_delete' => '1'])->assertForbidden();
        $this->assertDatabaseHas('patients', ['id' => $this->patient->id]);
        $this->assertDatabaseHas('data_rights_requests', ['patient_id' => $this->patient->id]);
    }

    public function test_local_patient_deletion_removes_privacy_case_and_export_artifact(): void
    {
        Storage::fake('privacy');
        $scope = ['patient_id' => $this->patient->id, 'practice_id' => $this->patient->practice_id];
        $requestId = DB::table('data_rights_requests')->insertGetId($scope + [
            'public_id' => (string) Str::uuid(), 'type' => 'access', 'status' => 'completed',
        ]);
        DB::table('data_rights_events')->insert($scope + [
            'data_rights_request_id' => $requestId, 'actor_user_id' => auth()->id(),
            'action' => 'request_updated', 'to_status' => 'completed', 'created_at' => now(),
        ]);
        $exportId = (string) Str::uuid();
        DB::table('privacy_exports')->insert($scope + [
            'public_id' => $exportId, 'data_rights_request_id' => $requestId,
            'generated_by_user_id' => auth()->id(), 'categories' => json_encode(['profile']),
            'expires_at' => now()->addHour(),
        ]);
        Storage::disk('privacy')->put($exportId.'.json.enc', 'fictional encrypted artifact');

        $this->delete($this->url('/patients/'.$this->patient->public_id), ['confirm_delete' => '1'])
            ->assertRedirect($this->url('/patients'));

        foreach (['patients', 'data_rights_requests', 'data_rights_events', 'privacy_exports'] as $table) {
            $this->assertDatabaseMissing($table, $scope);
        }
        Storage::disk('privacy')->assertMissing($exportId.'.json.enc');
        $this->assertDatabaseHas('audit_events', ['action' => 'patient.deleted', 'resource_public_id' => $this->patient->public_id]);
    }

    public function test_opening_setup_does_not_create_a_consultation(): void
    {
        $this->get($this->url('/patients/'.$this->patient->public_id.'/consultations/create'))->assertOk();
        $this->assertDatabaseCount('consultations', 0);
    }

    public function test_save_reopen_retry_and_complete_are_explicit_and_persisted(): void
    {
        $c = $this->start();
        $this->assertDatabaseCount('consultation_transcripts', 0);
        $this->assertDatabaseCount('consultation_documentations', 0);
        foreach (['en', 'fr'] as $locale) {
            $html = $this->get('/'.$locale.'/nutritionist/consultations/'.$c->public_id.'/workspace')->assertOk()
                ->assertSee('data-clinical-persistence', false)
                ->assertSee(trans('stored_scribe.save', [], $locale))
                ->assertDontSee('type="checkbox"', false)
                ->assertDontSee('data-clinical-fixture', false)
                ->getContent();
            $this->assertSame(1, substr_count($html, 'data-stored-transcript'));
            $this->assertStringContainsString('data-note-panel hidden', $html);
        }
        $this->post($this->url('/consultations/'.$c->public_id.'/complete'), ['confirmed' => 1])->assertSessionHasErrors('review');
        for ($i = 0; $i < 2; $i++) {
            $this->postJson($this->url('/consultations/'.$c->public_id.'/save'), $this->payload())->assertOk();
        }
        $this->assertDatabaseCount('consultation_transcripts', 1);
        $this->assertDatabaseCount('consultation_documentations', 1);
        $this->assertSame('review', $c->fresh()->status);
        $this->get($this->url('/consultations/'.$c->public_id.'/workspace'))->assertOk()->assertDontSee('Fictional summary')->assertSee('Fictional conversation about a food diary.');
        $this->get($this->url('/consultations/'.$c->public_id))->assertOk()->assertSee('Fictional summary');
        $this->get($this->url('/patients/'.$this->patient->public_id))->assertOk()->assertSee('Review food diary');
        $this->post($this->url('/consultations/'.$c->public_id.'/complete'), [])->assertSessionHasErrors('confirmed');
        $this->post($this->url('/consultations/'.$c->public_id.'/complete'), ['confirmed' => 1])->assertRedirect();
        $this->assertSame('completed', $c->fresh()->status);
        $this->get($this->url('/consultations/'.$c->public_id))->assertOk()->assertSee('Fictional summary');
        $this->get($this->url('/consultations/'.$c->public_id.'/workspace'))->assertRedirect();
        $this->postJson($this->url('/consultations/'.$c->public_id.'/save'), $this->payload())->assertUnprocessable();
    }

    public function test_only_reviewed_selected_format_and_separately_reviewed_pes_are_saved(): void
    {
        $c = $this->start();
        $payload = $this->payload('soap');
        $payload['documentation']['consultation_summary'] = 'Unreviewed general draft';
        $payload['documentation']['pes_statement'] = 'Unreviewed PES';
        $this->postJson($this->url('/consultations/'.$c->public_id.'/save'), $payload)->assertOk();
        $saved = $c->fresh()->documentation->content;
        $this->assertNull($saved['consultation_summary']);
        $this->assertNull($saved['pes_statement']);
        $this->assertSame('Fictional reviewed section', $saved['soap']['subjective']);
        $payload['pes_reviewed'] = true;
        $this->postJson($this->url('/consultations/'.$c->public_id.'/save'), $payload)->assertOk();
        $this->assertSame('Unreviewed PES', $c->fresh()->documentation->content['pes_statement']);
    }

    public function test_unreviewed_flagged_or_malformed_documentation_is_not_persisted(): void
    {
        $c = $this->start();
        $url = $this->url('/consultations/'.$c->public_id.'/save');
        foreach (['unreviewed', 'flagged', 'schema', 'type', 'unknown', 'empty_transcript'] as $case) {
            $data = $this->payload();
            if ($case === 'unreviewed') {
                $data['review']['sections']['follow_up']['reviewed'] = false;
            }if ($case === 'flagged') {
                $data['review']['sections']['follow_up']['needs_clarification'] = true;
            }if ($case === 'schema') {
                unset($data['documentation']['soap']);
            }if ($case === 'type') {
                $data['documentation']['follow_up'] = [];
            }if ($case === 'unknown') {
                $data['documentation']['raw_provider'] = ['bad'];
            }if ($case === 'empty_transcript') {
                $data['transcript'] = '';
            }$this->postJson($url, $data)->assertUnprocessable();
        }
        $this->assertDatabaseCount('consultation_transcripts', 0);
        $this->assertDatabaseCount('consultation_documentations', 0);
        $this->assertNull($c->fresh()->saved_at);
    }

    public function test_transcript_only_save_and_no_empty_transcript_rows(): void
    {
        $c = $this->start();
        $url = $this->url('/consultations/'.$c->public_id.'/save');
        $this->postJson($url, ['transcript' => null])->assertOk();
        $this->assertDatabaseCount('consultation_transcripts', 0);
        $this->postJson($url, ['transcript' => 'Fictional retained transcript'])->assertOk();
        $this->assertDatabaseCount('consultation_transcripts', 1);
        $this->assertDatabaseCount('consultation_documentations', 0);
        $this->post($this->url('/consultations/'.$c->public_id.'/complete'), ['confirmed' => 1])->assertSessionHasErrors('review');
    }

    public function test_saved_review_with_clarification_cannot_complete(): void
    {
        $c = $this->start();
        app(ConsultationStore::class)->save($c, $this->payload());
        $doc = $c->fresh()->documentation;
        $review = $doc->review;
        $review['sections']['follow_up']['needs_clarification'] = true;
        $doc->update(['review' => $review]);
        $this->post($this->url('/consultations/'.$c->public_id.'/complete'), ['confirmed' => 1])->assertSessionHasErrors('review');
        $this->assertSame('review', $c->fresh()->status);
    }

    public function test_atomic_save_rolls_back_documentation_if_transcript_insert_fails(): void
    {
        $c = $this->start();
        ConsultationTranscript::creating(function () {
            throw new \RuntimeException('Simulated insert failure');
        });
        try {
            app(ConsultationStore::class)->save($c, $this->payload());
            $this->fail('Expected failure');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated insert failure', $e->getMessage());
        } finally {
            ConsultationTranscript::flushEventListeners();
        }
        $this->assertDatabaseCount('consultation_documentations', 0);
        $this->assertDatabaseCount('consultation_transcripts', 0);
        $this->assertNull($c->fresh()->saved_at);
    }

    public function test_cross_practice_consultation_endpoints_and_composite_foreign_keys(): void
    {
        $other = Patient::factory()->create();
        $practitioner = Practitioner::factory()->create(['practice_id' => $other->practice_id]);
        $c = new Consultation(['consultation_language' => 'en']);
        $c->practice_id = $other->practice_id;
        $c->patient_id = $other->id;
        $c->practitioner_id = $practitioner->id;
        $c->save();
        foreach (['', '/workspace'] as $suffix) {
            $this->get($this->url('/consultations/'.$c->public_id.$suffix))->assertNotFound();
        }
        foreach (['/save', '/complete', '/analyze', '/document'] as $suffix) {
            $this->postJson($this->url('/consultations/'.$c->public_id.$suffix), $this->payload() + ['confirmed' => 1])->assertNotFound();
        }
        $this->expectException(QueryException::class);
        DB::table('consultations')->insert(['public_id' => (string) Str::ulid(), 'practice_id' => $this->patient->practice_id, 'patient_id' => $other->id, 'practitioner_id' => app(CurrentPractitioner::class)->resolve()->id, 'status' => 'draft']);
    }

    public function test_multiple_independently_reviewed_formats_are_saved_but_unreviewed_formats_are_not(): void
    {
        $c = $this->start();
        $data = $this->payload();
        $data['documentation']['soap']['subjective'] = 'Reviewed SOAP';
        $data['documentation']['adime']['assessment'] = 'Unreviewed ADIME';
        $data['review']['formats'] = ['general' => $data['review']['sections'], 'soap' => array_fill_keys(ConsultationStore::reviewKeys('soap'), ['reviewed' => true, 'needs_clarification' => false]), 'adime' => array_fill_keys(ConsultationStore::reviewKeys('adime'), ['reviewed' => false, 'needs_clarification' => false])];
        $this->postJson($this->url('/consultations/'.$c->public_id.'/save'), $data)->assertOk();
        $saved = $c->fresh()->documentation->content;
        $this->assertSame('Reviewed SOAP', $saved['soap']['subjective']);
        $this->assertNull($saved['adime']['assessment']);
    }

    public function test_provider_failure_preserves_runtime_transcript_without_database_write(): void
    {
        $c = $this->start();
        config(['voice-poc.api_key' => 'test-key']);
        Http::fake(['api.openai.com/*' => Http::response([], 503)]);
        $this->postJson($this->url('/consultations/'.$c->public_id.'/document'), ['consent' => 1, 'fictional_consent' => 1, 'include_context' => false, 'transcript' => 'Fictional surviving transcript'])->assertStatus(503)->assertJsonPath('transcript', 'Fictional surviving transcript');
        $this->assertDatabaseCount('consultation_transcripts', 0);
        $this->assertDatabaseCount('consultation_documentations', 0);
        Http::assertSentCount(1);
    }

    public function test_stored_audio_pipeline_uses_http_fakes_and_cleans_temporary_audio(): void
    {
        $c = $this->start();
        $this->post($this->url('/consultations/'.$c->public_id.'/recording-consent'), ['action'=>'obtain','acknowledgement'=>1])->assertRedirect();
        config(['voice-poc.api_key' => 'test-key', 'voice-poc.openrouter.api_key' => 'test-router', 'voice-poc.primary_provider' => 'openrouter', 'voice-poc.primary_model' => 'configured-primary']);
        $draft = ConsultationStore::blank();
        $draft['diagnosis_evidence'] = ['practitioner_quote' => null, 'supporting_quote' => null, 'explicit_practitioner_attribution' => false];
        Http::fake(['openrouter.ai/api/v1/audio/transcriptions' => Http::response(['text' => 'Fictional transcribed audio']), 'api.openai.com/*' => Http::response(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode($draft)]]]]])]);
        $audio = UploadedFile::fake()->createWithContent('fictional.wav', 'RIFF'.pack('V', 1636).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16).'data'.pack('V', 1600).str_repeat("\0", 1600));
        $path = $audio->getRealPath();
        $this->post($this->url('/consultations/'.$c->public_id.'/analyze'), ['audio' => $audio, 'consent' => 1, 'fictional_consent' => 1, 'include_context' => 0], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('transcript', 'Fictional transcribed audio');
        $this->assertFileDoesNotExist($path);
        $this->assertDatabaseCount('consultation_transcripts', 0);
        Http::assertSentCount(2);
    }

    public function test_simple_workspace_transcription_requires_saved_permission_and_does_not_draft_a_note(): void
    {
        $consultation = $this->start();
        $base = $this->url('/consultations/'.$consultation->public_id);
        config([
            'voice-poc.api_key' => '', 'voice-poc.openrouter.api_key' => 'test-router',
            'voice-poc.primary_provider' => 'openrouter', 'voice-poc.primary_model' => 'configured-primary',
        ]);
        Http::fake(['openrouter.ai/api/v1/audio/transcriptions' => Http::response(['text' => "Fictional conversation.\n\nA second paragraph."])]);
        $audio = fn () => UploadedFile::fake()->createWithContent('fictional.wav',
            'RIFF'.pack('V', 1636).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16).'data'.pack('V', 1600).str_repeat("\0", 1600));
        $upload = fn ($file) => $this->post($base.'/transcribe', ['audio' => $file], ['Accept' => 'application/json']);

        $upload($audio())->assertStatus(409)->assertJsonPath('error_code', 'consent');
        Http::assertNothingSent();
        $this->postJson($base.'/recording-consent', ['action' => 'obtain'])->assertUnprocessable();
        $this->postJson($base.'/recording-consent', ['action' => 'obtain', 'acknowledgement' => 1])->assertOk()->assertJsonPath('allowed', true);
        $file = $audio();
        $temporaryPath = $file->getRealPath();
        $upload($file)->assertOk()->assertExactJson(['transcript' => "Fictional conversation.\n\nA second paragraph."]);
        $this->assertFileDoesNotExist($temporaryPath);
        $this->assertDatabaseCount('consultation_transcripts', 0);
        $this->postJson($base.'/save', ['transcript' => "Fictional conversation.\n\nEdited second paragraph."])->assertOk();
        $this->get($base.'/workspace')->assertOk()->assertSee('Edited second paragraph.');
        $this->assertDatabaseHas('consultation_transcripts', ['consultation_id' => $consultation->id, 'content' => "Fictional conversation.\n\nEdited second paragraph."]);
        $this->assertDatabaseCount('consultation_documentations', 0);
        $this->postJson($base.'/recording-consent', ['action' => 'withdraw'])->assertOk()->assertJsonPath('allowed', false);
        $upload($audio())->assertStatus(409);
        Http::assertSentCount(1);
    }

    public function test_new_transcript_without_documentation_invalidates_older_review(): void
    {
        $c = $this->start();
        app(ConsultationStore::class)->save($c, $this->payload());
        $this->postJson($this->url('/consultations/'.$c->public_id.'/save'), ['transcript' => 'A different fictional consultation transcript'])->assertOk();
        $this->assertFalse($c->fresh()->documentation->review['sections']['follow_up']['reviewed']);
        $this->assertSame('needs_review', $c->fresh()->documentation->status);
        $this->post($this->url('/consultations/'.$c->public_id.'/complete'), ['confirmed' => 1])->assertSessionHasErrors('review');
    }

    public function test_malformed_review_returns_validation_and_transcript_whitespace_is_preserved(): void
    {
        $c = $this->start();
        $url = $this->url('/consultations/'.$c->public_id.'/save');
        $data = $this->payload();
        $data['review']['sections'] = 'invalid';
        $this->postJson($url, $data)->assertUnprocessable();
        $this->postJson($url, ['transcript' => "  Fictional exact transcript.\n"])->assertOk();
        $this->assertSame("  Fictional exact transcript.\n", $c->fresh()->transcript->content);
    }

    public function test_resolver_fails_closed_outside_local_testing(): void
    {
        $this->productionConfiguration();
        $this->get($this->url('/patients'))->assertOk();
        \Illuminate\Support\Facades\Auth::logout();
        $this->get($this->url('/patients'))->assertRedirect('/en/login');
    }

    public function test_real_documentation_generation_does_not_implicitly_persist(): void
    {
        $c = $this->start();
        $draft = ConsultationStore::blank();
        $draft['diagnosis_evidence'] = ['practitioner_quote' => null, 'supporting_quote' => null, 'explicit_practitioner_attribution' => false];
        Http::fake(['api.openai.com/*' => Http::response(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode($draft)]]]]])]);
        config(['voice-poc.api_key' => 'test-key']);
        $response = $this->postJson($this->url('/consultations/'.$c->public_id.'/document'), ['consent' => true, 'fictional_consent' => true, 'include_context' => false, 'transcript' => 'Fictional speech']);
        $response->assertOk();
        $this->assertDatabaseCount('consultation_documentations', 0);
        $this->assertDatabaseCount('consultation_transcripts', 0);
        Http::assertSentCount(1);
    }

    public function test_post_transcript_actions_use_saved_source_and_require_explicit_review_or_plan_save(): void
    {
        $consultation = $this->start();
        $url = $this->url('/consultations/'.$consultation->public_id);
        $source = 'Fictional patient requested ideas for breakfast.';
        $revision = hash('sha256', $source);
        config(['voice-poc.api_key' => 'test-key']);
        $this->postJson($url.'/note/generate', ['source' => $revision])->assertUnprocessable();
        $this->postJson($url.'/save', ['transcript' => $source])->assertOk()->assertJsonPath('transcript_revision', $revision);
        $this->get($url.'/workspace')->assertOk()->assertSee('Generate Care Plan')->assertSee('Generate consultation note');
        $this->get('/fr/nutritionist/consultations/'.$consultation->public_id.'/workspace')
            ->assertOk()->assertSee('Générer un plan de soins nutritionnels');

        $note = ConsultationStore::blank();
        $note['nutrition_goals'] = 'Discuss breakfast ideas';
        $note['diagnosis_evidence'] = ['practitioner_quote' => null, 'supporting_quote' => null, 'explicit_practitioner_attribution' => false];
        $plan = array_fill_keys(\App\Services\AI\NutritionPlanService::FIELDS, null);
        $plan['plan_title'] = 'Fictional breakfast options';
        $plan['meal_days'] = array_map(static fn (int $day) => [
            'day' => $day,
            'meals' => [[
                'meal_type' => 'breakfast', 'title' => 'Breakfast idea '.$day,
                'description' => 'Optional breakfast idea for review.', 'ingredients' => [],
                'portion_guidance' => null, 'preparation_steps' => [],
                'nutrition' => array_fill_keys(['calories_kcal', 'protein_g', 'carbohydrate_g', 'fat_g', 'fibre_g', 'source'], null),
                'notes' => null, 'evidence' => [['source' => 'transcript', 'quote' => $source]],
            ]],
        ], range(1, 7));
        $plan['field_evidence'] = array_fill_keys(\App\Services\AI\NutritionPlanService::FIELDS, []);
        $plan['field_evidence']['plan_title'] = [['source' => 'transcript', 'quote' => $source]];

        $planAttempts = 0;
        Http::fake(['api.openai.com/*' => function ($request) use ($source, $note, $plan, &$planAttempts) {
            $payload = json_decode($request['input'][0]['content'][0]['text'], true);
            $isPlan = $request['text']['format']['name'] === 'nutrition_plan_draft';
            $this->assertSame($source, $isPlan ? $payload['evidence_sources']['transcript'] : $payload['transcript']);
            if ($isPlan) {
                $this->assertSame(7, $payload['duration_days']);
                $this->assertSame(7, $request['text']['format']['schema']['properties']['meal_days']['maxItems']);
                $this->assertStringContainsString('on EACH requested day', $request['instructions']);
            }

            $result = $isPlan ? $plan : $note;
            if ($isPlan && ++$planAttempts === 1) {
                $result['meal_days'] = array_slice($result['meal_days'], 0, 1);
            }

            return Http::response(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode($result)]]]]]);
        }]);

        $response = $this->post($url.'/nutrition-plans/from-transcript', ['transcript_revision' => $revision])
            ->assertOk()->assertSee('data-generated-plan', false)->assertSee('Fictional breakfast options');
        $this->assertMatchesRegularExpression('/data-generated-plan="([^"]+)"/', $response->getContent());
        preg_match('/data-generated-plan="([^"]+)"/', $response->getContent(), $matches);
        $generated = json_decode(html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(range(1, 7), array_column($generated['plan']['meal_days'], 'day'));
        $this->assertCount(7, $generated['plan']['meal_days']);
        $draft = $this->postJson($url.'/note/generate', ['source' => $revision])->assertOk()->assertJsonPath('note', "Nutrition goals\nDiscuss breakfast ideas");
        $this->assertDatabaseCount('nutrition_plans', 0);
        $this->assertDatabaseCount('consultation_documentations', 0);
        $this->postJson($url.'/note/save', ['source' => $revision, 'revision' => $draft->json('revision'), 'note' => 'Reviewed breakfast discussion.'])->assertOk();
        $this->get($url)->assertOk()->assertSee('Reviewed breakfast discussion.');
        $this->postJson($url.'/note/save', ['source' => $revision, 'revision' => $draft->json('revision'), 'note' => 'Stale note.'])->assertConflict();
        $this->postJson($url.'/save', ['transcript' => 'Corrected fictional transcript.'])->assertOk();
        $this->postJson($url.'/note/generate', ['source' => $revision])->assertConflict();
        $this->from($url.'/workspace')->post($url.'/nutrition-plans/from-transcript', ['transcript_revision' => $revision])
            ->assertRedirect($url.'/workspace')->assertSessionHas('scribe_plan_error');
        $this->assertSame(2, $planAttempts);
        Http::assertSentCount(3);
    }
}
