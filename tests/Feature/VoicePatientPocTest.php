<?php

namespace Tests\Feature;

use App\Services\AI\PatientExtractionService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VoicePatientPocTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['voice-poc.api_key' => 'secret-test-only', 'cache.default' => 'array']);
        Http::preventStrayRequests();
    }

    private function audio(): UploadedFile
    {
        // A real tiny WAV container for content-based MIME validation; no speech or health data.
        $samples = str_repeat("\0", 1600);
        $wav = 'RIFF'.pack('V', 36 + strlen($samples)).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16).'data'.pack('V', strlen($samples)).$samples;

        return UploadedFile::fake()->createWithContent('fictional-introduction.wav', $wav);
    }

    private function fields(array $overrides = []): array
    {
        return array_replace(['first_name' => 'Camille', 'last_name' => 'Martin', 'age' => 32, 'height_cm' => 168, 'weight_kg' => 64, 'missing_fields' => [], 'warnings' => []], $overrides);
    }

    private function resetHttp(): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
    }

    private function fakePipeline(string $transcript, array $fields): void
    {
        $this->resetHttp();
        Http::fake([
            'api.openai.com/v1/audio/transcriptions' => Http::response(['text' => $transcript]),
            'api.openai.com/v1/responses' => Http::response(['status' => 'completed', 'output' => [
                ['type' => 'reasoning', 'summary' => []],
                ['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode($fields)]]],
            ]]),
        ]);
    }

    private function events($response): array
    {
        $response->assertOk()->assertHeader('content-type', 'application/x-ndjson; charset=utf-8');

        return array_map(fn ($line) => json_decode($line, true, 32, JSON_THROW_ON_ERROR), array_filter(explode("\n", $response->streamedContent())));
    }

    private function process(UploadedFile $audio, string $locale = 'fr')
    {
        return $this->post('/'.$locale.'/poc/voice-patient-extraction/process', ['audio' => $audio, 'fictional_consent' => '1'], ['Accept' => 'application/json']);
    }

    public function test_page_is_localized_isolated_and_does_not_expose_the_key(): void
    {
        foreach (['fr' => 'en', 'en' => 'fr'] as $locale => $other) {
            $this->get('/'.$locale.'/poc/voice-patient-extraction/lab')->assertOk()
                ->assertSee(__('poc_voice.title', [], $locale))->assertSee(__('poc_voice.privacy', [], $locale))
                ->assertSee('href="/'.$other.'/poc/voice-patient-extraction/lab"', false)
                ->assertSee('name="_token"', false)->assertDontSee('secret-test-only')->assertDontSee('workspace-sidebar');
        }
        $this->assertSame(array_keys(Arr::dot(require lang_path('fr/poc_voice.php'))), array_keys(Arr::dot(require lang_path('en/poc_voice.php'))));
        $this->get('/de/poc/voice-patient-extraction')->assertNotFound();
    }

    public function test_complete_french_pipeline_uses_real_endpoint_contracts_without_database_queries(): void
    {
        $transcript = " Bonjour, je m'appelle Camille Martin, j'ai 32 ans, je mesure 1 mètre 68 et je pèse 64 kilos. ";
        $this->fakePipeline($transcript, $this->fields());
        DB::shouldReceive('connection')->never();
        $audio = $this->audio();
        $temporaryPath = $audio->getRealPath();
        $events = $this->events($this->process($audio));
        $this->assertSame(['received', 'transcribing', 'extracting', 'preparing'], array_column(array_filter($events, fn ($e) => $e['type'] === 'stage'), 'stage'));
        $this->assertSame($transcript, collect($events)->firstWhere('type', 'transcript')['text']);
        $result = collect($events)->firstWhere('type', 'result');
        foreach ($this->fields() as $key => $value) {
            $this->assertSame($value, $result['fields'][$key]);
        }
        $this->assertFileDoesNotExist($temporaryPath);
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/audio/transcriptions') && collect($request->data())->firstWhere('name', 'model')['contents'] === 'gpt-4o-transcribe' && collect($request->data())->firstWhere('name', 'response_format')['contents'] === 'json' && ! collect($request->data())->contains('name', 'language') && $request->hasFile('file', null, 'voice-note.wav'));
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/responses') && $request['store'] === false
            && $request['model'] === 'gpt-6-luna' && $request['input'][0]['content'][0]['text'] === $transcript
            && $request['text']['format']['strict'] === true && $request['text']['format']['schema'] === PatientExtractionService::schema());
        $this->assertStringNotContainsString('secret-test-only', json_encode($events));
    }

    public function test_complete_english_and_configurable_models(): void
    {
        config(['voice-poc.transcription_model' => 'gpt-4o-mini-transcribe', 'voice-poc.extraction_model' => 'test-extraction-model']);
        $this->fakePipeline("My name is John Smith. I'm 41 years old, 180 centimeters tall and weigh 82 kilograms.", $this->fields(['first_name' => 'John', 'last_name' => 'Smith', 'age' => 41, 'height_cm' => 180, 'weight_kg' => 82]));
        $events = $this->events($this->process($this->audio(), 'en'));
        $result = collect($events)->firstWhere('type', 'result');
        $this->assertSame('John', $result['fields']['first_name']);
        $this->assertSame(82, $result['fields']['weight_kg']);
        $this->assertSame('test-extraction-model', $result['model']);
        $this->assertSame('gpt-4o-mini-transcribe', collect($events)->firstWhere('type', 'transcript')['model']);
    }

    public function test_missing_ambiguous_and_out_of_bounds_values_are_never_filled(): void
    {
        foreach ([
            $this->fields(['first_name' => 'Léa', 'age' => 27, 'height_cm' => null, 'weight_kg' => null, 'missing_fields' => ['height_cm', 'weight_kg']]),
            $this->fields(['height_cm' => null, 'weight_kg' => null, 'missing_fields' => ['height_cm', 'weight_kg'], 'warnings' => ['Taille et poids ambigus.']]),
            $this->fields(['age' => 999, 'height_cm' => 1.68, 'weight_kg' => -3]),
        ] as $fields) {
            $this->fakePipeline("Bonjour, je m'appelle Léa Martin et j'ai 27 ans.", $fields);
            $result = collect($this->events($this->process($this->audio())))->firstWhere('type', 'result')['fields'];
            $this->assertNull($result['height_cm']);
            $this->assertNull($result['weight_kg']);
            $this->assertContains('height_cm', $result['missing_fields']);
            if ($fields['age'] === 999) {
                $this->assertNull($result['age']);
                $this->assertContains('age', $result['review_fields']);
                $this->assertNotEmpty($result['warnings']);
            }
        }
    }

    public function test_upload_validation_rejects_content_extension_size_and_missing_consent_before_api(): void
    {
        $url = '/fr/poc/voice-patient-extraction/process';
        $this->postJson($url, [])->assertStatus(422);
        $invalid = UploadedFile::fake()->createWithContent('intro.wav', '<?php echo "not audio";');
        $this->process(new UploadedFile($invalid->getRealPath(), 'intro.wav', 'audio/wav', null, true))->assertStatus(422);
        $this->process(UploadedFile::fake()->createWithContent('intro.exe', 'executable'))->assertStatus(422);
        $this->process(UploadedFile::fake()->create('large.wav', 9000, 'audio/wav'))->assertStatus(422);
        $this->post($url, ['audio' => $this->audio()], ['Accept' => 'application/json'])->assertStatus(422);
        Http::assertNothingSent();
    }

    public function test_missing_key_is_safe_and_removes_the_temporary_upload(): void
    {
        config(['voice-poc.api_key' => '']);
        $audio = $this->audio();
        $path = $audio->getRealPath();
        $this->process($audio)->assertStatus(503)->assertJsonPath('message', __('poc_voice.errors.configuration'));
        $this->assertFileDoesNotExist($path);
        Http::assertNothingSent();
    }

    public function test_upstream_errors_are_sanitized_and_never_retried_or_logged_with_payloads(): void
    {
        Log::spy();
        foreach ([401 => 'authentication', 429 => 'rate_limit', 500 => 'transcription_failed'] as $status => $reason) {
            $this->resetHttp();
            Http::fake(['*' => Http::response(['error' => ['message' => 'secret-test-only PRIVATE TRANSCRIPT']], $status)]);
            $audio = $this->audio();
            $path = $audio->getRealPath();
            $events = $this->events($this->process($audio));
            $this->assertSame(__('poc_voice.errors.'.$reason), collect($events)->firstWhere('type', 'error')['message']);
            $this->assertNull(collect($events)->firstWhere('type', 'result'));
            $this->assertFileDoesNotExist($path);
            $this->assertStringNotContainsString('secret-test-only', json_encode($events));
            Http::assertSentCount(1);
        }
        Log::shouldNotHaveReceived('error');
        Log::shouldHaveReceived('warning')->withArgs(fn ($message, $context) => ! str_contains(json_encode($context), 'PRIVATE TRANSCRIPT'))->atLeast()->once();
    }

    public function test_extraction_failure_preserves_transcript_and_invalid_structured_data_is_rejected(): void
    {
        foreach ([['status' => 'incomplete'], ['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => 'not json']]]]], ['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'refusal', 'refusal' => 'no']]]]]] as $body) {
            $this->resetHttp();
            Http::fake(['api.openai.com/v1/audio/transcriptions' => Http::response(['text' => 'Fictional transcript']), 'api.openai.com/v1/responses' => Http::response($body)]);
            $events = $this->events($this->process($this->audio()));
            $this->assertSame('Fictional transcript', collect($events)->firstWhere('type', 'transcript')['text']);
            $this->assertNotNull(collect($events)->firstWhere('type', 'error'));
            $this->assertNull(collect($events)->firstWhere('type', 'result'));
        }
    }

    public function test_empty_transcript_and_timeout_stop_before_extraction(): void
    {
        Http::fake(['*' => Http::response(['text' => ' '])]);
        $events = $this->events($this->process($this->audio()));
        $this->assertSame(__('poc_voice.errors.empty_transcript'), collect($events)->firstWhere('type', 'error')['message']);
        Http::assertSentCount(1);
        $this->resetHttp();
        Http::fake(['*' => Http::failedConnection()]);
        $events = $this->events($this->process($this->audio()));
        $this->assertSame(__('poc_voice.errors.timeout'), collect($events)->firstWhere('type', 'error')['message']);
    }

    public function test_poc_post_retains_csrf_and_rate_limit_middleware(): void
    {
        $this->get('/fr/poc/voice-patient-extraction')->assertOk();
        $route = Route::getRoutes()->getByName('poc.voice-patient.process');
        $middleware = app('router')->gatherRouteMiddleware($route);
        $this->assertContains(PreventRequestForgery::class, $middleware);
        $this->assertTrue(collect($middleware)->contains(fn ($m) => str_contains($m, 'ThrottleRequests')));
        // Unit tests normally bypass CSRF. Switch only the environment for this negative request.
        $this->app->instance('env','local');
        $this->postJson('/fr/poc/voice-patient-extraction/process',[])->assertStatus(419);
        Http::assertNothingSent();
    }
}
