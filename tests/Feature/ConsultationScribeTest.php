<?php

namespace Tests\Feature;

use App\Services\AI\ConsultationDocumentationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConsultationScribeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['voice-poc.api_key' => 'secret-openai', 'voice-poc.openrouter.api_key' => 'secret-router', 'voice-poc.primary_provider' => 'openrouter', 'voice-poc.primary_model' => 'configured-primary', 'cache.default' => 'array']);
        Http::preventStrayRequests();
    }

    private function audio(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('fictional.wav', 'RIFF'.pack('V', 1636).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16).'data'.pack('V', 1600).str_repeat("\0", 1600));
    }

    private function draft(): array
    {
        return array_fill_keys(ConsultationDocumentationService::SECTIONS, null) + ['soap' => array_fill_keys(ConsultationDocumentationService::FORMATS['soap'], null), 'adime' => array_fill_keys(ConsultationDocumentationService::FORMATS['adime'], null), 'pes_statement' => null, 'diagnosis_evidence' => ['practitioner_quote' => null, 'supporting_quote' => null, 'explicit_practitioner_attribution' => false]];
    }

    private function response(array $draft): array
    {
        return ['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode($draft)]]]]];
    }

    private function send(?UploadedFile $audio = null, string $locale = 'en', array $overrides = [])
    {
        return $this->post('/'.$locale.'/previews/nutritionist/consultations/lea-martin-1/analyze', array_replace(['audio' => $audio ?? $this->audio(), 'consent' => '1', 'fictional_consent' => '1', 'include_context' => '1', 'context' => 'Fictional preparation'], $overrides), ['Accept' => 'application/json']);
    }

    public function test_live_workspace_is_localized_patient_linked_and_does_not_request_permission_on_load(): void
    {
        foreach (['fr', 'en'] as $locale) {
            $this->get('/'.$locale.'/previews/nutritionist/consultations/lea-martin-1/workspace')->assertOk()
                ->assertSee('data-scribe-approve', false)->assertDontSee('data-clinical-save-reviewed', false);
            $this->get('/'.$locale.'/previews/nutritionist/consultations/lea-martin-1/workspace')->assertOk()->assertSee('data-scribe', false)->assertSee(trans('scribe.record', [], $locale))->assertSee('data-live-review hidden', false)->assertSee('data-patient="lea-martin"', false)->assertDontSee('secret-router')->assertDontSee('microsoft/mai-transcribe');
            $this->get('/'.$locale.'/previews/nutritionist/consultations/create?patient=lea-martin')->assertOk()->assertSee('value="lea-martin" selected', false);
        }
        Http::assertNothingSent();
    }

    public function test_real_shared_pipeline_contract_returns_conservative_draft_and_deletes_audio_without_database(): void
    {
        $draft = $this->draft();
        $draft['dietary_patterns'] = 'Oats most mornings; breakfast skipped twice weekly.';
        $draft['anthropometrics'] = 'Reported current weight: 64 kg.';
        $draft['agreed_actions'] = 'Have breakfast daily.';
        Http::fake(['openrouter.ai/api/v1/audio/transcriptions' => Http::response(['text' => ' Actual fictional consultation. ']), 'api.openai.com/v1/responses' => Http::response($this->response($draft))]);
        DB::shouldReceive('connection')->never();
        $audio = $this->audio();
        $path = $audio->getRealPath();
        $response = $this->send($audio)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertJsonPath('patient_id', 'lea-martin')->assertJsonPath('transcript', ' Actual fictional consultation. ')->assertJsonPath('draft.anthropometrics', 'Reported current weight: 64 kg.')->assertJsonPath('draft.pes_statement', null)->assertJsonPath('draft.allergies_and_intolerances', null);
        $this->assertFileDoesNotExist($path);
        Http::assertSentCount(2);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/audio/transcriptions') && $r['model'] === 'configured-primary');
        Http::assertSent(function ($r) {
            if (! str_ends_with($r->url(), '/responses')) {
                return false;
            }$input = json_decode($r['input'][0]['content'][0]['text'], true);

            return $r['store'] === false && $r['text']['format']['schema'] === ConsultationDocumentationService::schema() && $input['fictional_patient_context']['name'] === 'Léa Martin' && ! isset($input['fictional_patient_context']['email']) && str_contains($r['instructions'], 'NEVER invent diagnoses');
        });
        foreach (['model', 'generation_id', 'http_status', 'secret-router', 'secret-openai', 'diagnosis_evidence'] as $hidden) {
            $response->assertDontSee($hidden);
        }
    }

    public function test_unsupported_pes_and_diagnosis_are_removed_even_if_model_fills_them(): void
    {
        $draft = $this->draft();
        $draft['pes_statement'] = 'Invented diagnosis';
        $draft['soap']['assessment'] = 'Invented';
        $draft['adime']['diagnosis'] = 'Invented';
        $draft['diagnosis_evidence'] = ['practitioner_quote' => 'Not in the transcript', 'supporting_quote' => 'Also absent from transcript', 'explicit_practitioner_attribution' => true];
        Http::fake(['openrouter.ai/*' => Http::response(['text' => 'I feel tired in the afternoon.']), 'api.openai.com/*' => Http::response($this->response($draft))]);
        $this->send()->assertOk()->assertJsonPath('draft.pes_statement', null)->assertJsonPath('draft.soap.assessment', null)->assertJsonPath('draft.adime.diagnosis', null)->assertJsonPath('draft.recommendations_discussed', null);
    }

    public function test_consent_format_and_context_validation_prevent_api_calls_and_clean_audio(): void
    {
        foreach ([['consent' => '0'], ['fictional_consent' => '0'], ['context' => str_repeat('x', 3001)], ['include_context' => 'no']] as $changes) {
            $audio = $this->audio();
            $path = $audio->getRealPath();
            $this->send($audio, 'fr', $changes)->assertStatus(422);
            $this->assertFileDoesNotExist($path);
        }
        $this->send(UploadedFile::fake()->createWithContent('bad.exe', 'bad'))->assertStatus(422);
        Http::assertNothingSent();
    }

    public function test_failed_transcription_is_safe_and_not_retried(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'secret-router PRIVATE']], 429)]);
        $audio = $this->audio();
        $path = $audio->getRealPath();
        $this->send($audio)->assertStatus(503)->assertJsonPath('failed_stage', 'transcription')->assertJsonPath('transcript', null)->assertDontSee('PRIVATE')->assertDontSee('secret-router')->assertDontSee('HTTP');
        Http::assertSentCount(1);
        $this->assertFileDoesNotExist($path);
    }

    public function test_openrouter_authentication_failure_explains_the_blocker_without_exposing_details(): void
    {
        Http::fake(['openrouter.ai/*' => Http::response(['error' => ['message' => 'private-provider-detail']], 401)]);

        foreach (['en', 'fr'] as $locale) {
            $audio = $this->audio();
            $path = $audio->getRealPath();
            $this->send($audio, $locale)->assertStatus(503)
                ->assertHeader('Cache-Control', 'no-store, private')
                ->assertJsonPath('failed_stage', 'transcription')
                ->assertJsonPath('error_code', 'transcription_access')
                ->assertJsonPath('message', trans('scribe.errors.transcription_access', [], $locale))
                ->assertJsonPath('transcript', null)
                ->assertDontSee('private-provider-detail')
                ->assertDontSee('secret-router');
            $this->assertFileDoesNotExist($path);
        }

        Http::assertSentCount(2);
    }

    public function test_documentation_failure_preserves_transcript_and_document_retry_makes_no_stt_request(): void
    {
        Http::fake(['openrouter.ai/*' => Http::response(['text' => 'Fictional breakfast conversation.']), 'api.openai.com/*' => Http::sequence()->push(['status' => 'incomplete'])->push($this->response($this->draft()))]);
        $this->send()->assertStatus(503)->assertJsonPath('failed_stage', 'documentation')->assertJsonPath('transcript', 'Fictional breakfast conversation.');
        $this->postJson('/en/previews/nutritionist/consultations/lea-martin-1/document', ['consent' => '1', 'fictional_consent' => '1', 'include_context' => '0', 'transcript' => 'Fictional breakfast conversation.'])->assertOk()->assertJsonPath('draft.pes_statement', null);
        Http::assertSentCount(3);
        $this->assertCount(1, Http::recorded(fn ($r) => str_contains($r->url(), 'openrouter')));
    }

    public function test_context_can_be_explicitly_excluded_and_unsupported_schema_is_rejected(): void
    {
        $draft = $this->draft();
        $draft['unexpected'] = 'diagnosis';
        Http::fake(['openrouter.ai/*' => Http::response(['text' => 'Fictional note.']), 'api.openai.com/*' => Http::response($this->response($draft))]);
        $this->send(null, 'en', ['include_context' => '0'])->assertStatus(503)->assertJsonMissingPath('draft');
        Http::assertSent(function ($r) {
            return ! str_ends_with($r->url(),'/responses') || json_decode($r['input'][0]['content'][0]['text'],true)['fictional_patient_context'] === [];
        });
    }
}
