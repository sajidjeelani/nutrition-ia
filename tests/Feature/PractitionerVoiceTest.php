<?php

namespace Tests\Feature;

use App\Services\AI\PatientExtractionService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PractitionerVoiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['voice-poc.api_key' => 'secret-openai', 'voice-poc.openrouter.api_key' => 'secret-router', 'voice-poc.primary_provider' => 'openrouter', 'voice-poc.primary_model' => 'configured-stt', 'cache.default' => 'array']);
        Http::preventStrayRequests();
    }

    private function audio(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('fictional.wav', 'RIFF'.pack('V', 1636).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16).'data'.pack('V', 1600).str_repeat("\0", 1600));
    }

    private function fields(): array
    {
        return ['first_name' => 'Alex', 'last_name' => 'Example', 'age' => 40, 'height_cm' => 172, 'weight_kg' => 70, 'chief_complaint' => 'Sore throat', 'symptom_duration' => '1 week', 'missing_fields' => [], 'warnings' => []];
    }

    private function pipeline(array $fields, string $transcript = 'Fictional patient statement.'): void
    {
        Http::fake([
            'openrouter.ai/api/v1/audio/transcriptions' => Http::response(['text' => $transcript, 'usage' => ['cost' => .01], 'id' => 'private-generation']),
            'api.openai.com/v1/audio/transcriptions' => Http::response(['text' => $transcript]),
            'api.openai.com/v1/responses' => Http::response(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode($fields)]]]]]),
        ]);
    }

    public function test_clean_localized_page_and_separate_lab(): void
    {
        foreach (['fr', 'en'] as $locale) {
            $html = $this->get('/'.$locale.'/poc/voice-patient-extraction')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->getContent();
            $this->assertStringContainsString(trans('voice_note.title', [], $locale), html_entity_decode($html));
            foreach (['OpenRouter', 'OpenAI', 'Model A', 'ModÃ¨le A', 'gpt-', 'mai-transcribe', 'data-comparison', 'data-metric', 'data-extraction-json', 'extraction/lab'] as $technical) {
                $this->assertStringNotContainsString($technical, $html);
            }
            $this->assertStringContainsString('data-report hidden', $html);
            foreach ([...PatientExtractionService::FIELDS, 'chief_complaint', 'symptom_duration'] as $field) {
                $this->assertStringContainsString('data-field="'.$field.'"', $html);
            }
            $this->assertStringNotContainsString('readonly', $html);
            $this->assertStringContainsString('/'.$locale.'/poc/voice-patient-extraction/analyze', $html);
            $this->get('/'.$locale.'/poc/voice-patient-extraction/lab')->assertOk()->assertSee('microsoft/mai-transcribe-2');
        }
        $this->productionConfiguration();
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->get('/en/poc/voice-patient-extraction/lab')->assertNotFound();
        $this->postJson('/en/poc/voice-patient-extraction/process')->assertNotFound();
    }

    public function test_one_configured_stt_request_and_reported_information_without_technical_metadata_or_database(): void
    {
        $this->pipeline($this->fields(), ' Exact fictional statement. ');
        DB::shouldReceive('connection')->never();
        $audio = $this->audio();
        $path = $audio->getRealPath();
        $response = $this->post('/en/poc/voice-patient-extraction/analyze', ['audio' => $audio, 'fictional_consent' => '1', 'engine' => 'compare', 'model' => 'attacker-model'], ['Accept' => 'application/json'])->assertOk();
        $response->assertExactJson(['transcript' => ' Exact fictional statement. ', 'fields' => array_diff_key($this->fields(), array_flip(['missing_fields', 'warnings'])), 'needs_review' => false]);
        $this->assertFileDoesNotExist($path);
        Http::assertSentCount(2);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/audio/transcriptions') && $r['model'] === 'configured-stt');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/responses') && $r['store'] === false && $r['text']['format']['schema'] === PatientExtractionService::schema(true) && str_contains($r['instructions'], 'do not diagnose') && str_contains($r['instructions'], 'only when explicitly stated'));
        foreach (['cost', 'model', 'http_status', 'generation', 'secret-', 'warnings'] as $hidden) {
            $response->assertDontSee($hidden);
        }
    }

    public function test_absent_reported_fields_remain_null_and_diagnosis_is_not_part_of_schema(): void
    {
        $fields = $this->fields();
        $fields['chief_complaint'] = null;
        $fields['symptom_duration'] = null;
        $this->pipeline($fields);
        $this->post('/fr/poc/voice-patient-extraction/analyze', ['audio' => $this->audio(), 'fictional_consent' => '1'])->assertOk()->assertJsonPath('fields.chief_complaint', null)->assertJsonPath('fields.symptom_duration', null);
        $this->assertArrayNotHasKey('diagnosis', PatientExtractionService::schema(true)['properties']);
        Http::assertSentCount(2);
    }

    public function test_safe_errors_and_validation_cleanup(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'PRIVATE secret-router curl_errno 7']], 429)]);
        $audio = $this->audio();
        $path = $audio->getRealPath();
        $this->post('/en/poc/voice-patient-extraction/analyze', ['audio' => $audio, 'fictional_consent' => '1'])->assertStatus(503)->assertExactJson(['message' => trans('voice_note.errors.unavailable', [], 'en')]);
        $this->assertFileDoesNotExist($path);
        Http::assertSentCount(1);
        $audio = $this->audio();
        $path = $audio->getRealPath();
        $this->post('/fr/poc/voice-patient-extraction/analyze', ['audio' => $audio])->assertStatus(422)->assertJsonPath('message', trans('voice_note.errors.consent', [], 'fr'));
        $this->assertFileDoesNotExist($path);
    }

    public function test_primary_openai_override_uses_existing_service(): void
    {
        config(['voice-poc.primary_provider' => 'openai']);
        $this->pipeline($this->fields());
        $this->post('/en/poc/voice-patient-extraction/analyze', ['audio' => $this->audio(), 'fictional_consent' => '1'])->assertOk();
        Http::assertSentCount(2);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'openrouter'));
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/audio/transcriptions') && collect($r->data())->firstWhere('name', 'model')['contents'] === 'configured-stt');
    }
}
