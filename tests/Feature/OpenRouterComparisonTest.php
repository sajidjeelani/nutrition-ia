<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Factory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OpenRouterComparisonTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['voice-poc.openrouter.api_key' => 'router-test-secret', 'voice-poc.api_key' => 'openai-test-secret', 'cache.default' => 'array']);
        Http::preventStrayRequests();
    }

    private function audio(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('fictional.wav', 'RIFF'.pack('V', 1636).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16).'data'.pack('V', 1600).str_repeat("\0", 1600));
    }

    private function fake(array $transcripts, array $heights = [168, 178], int $extractionStatus = 200): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        $index = 0;
        Http::fake(function ($request) use ($transcripts, $heights, $extractionStatus, &$index) {
            if (str_starts_with($request->url(), 'https://openrouter.ai/')) {
                $response = $transcripts[$request['model']];

                return is_int($response) ? Http::response(['error' => ['message' => 'PRIVATE router-test-secret']], $response) : Http::response(['text' => $response]);
            }
            $fields = ['first_name' => 'Camille', 'last_name' => 'Martin', 'age' => 32, 'height_cm' => $heights[$index++] ?? 168, 'weight_kg' => 64, 'missing_fields' => [], 'warnings' => []];

            return Http::response(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode($fields)]]]]], $extractionStatus);
        });
    }

    private function compare(UploadedFile $audio, string $locale = 'fr'): array
    {
        $response = $this->post('/'.$locale.'/poc/voice-patient-extraction/process', ['audio' => $audio, 'fictional_consent' => '1', 'engine' => 'compare'], ['Accept' => 'application/json'])->assertOk();

        return array_map(fn ($line) => json_decode($line, true, 32, JSON_THROW_ON_ERROR), array_filter(explode("\n", $response->streamedContent())));
    }

    public function test_page_defaults_to_comparison_and_keeps_direct_mode_and_localization(): void
    {
        foreach (['fr' => 'en', 'en' => 'fr'] as $locale => $other) {
            $html = $this->get('/'.$locale.'/poc/voice-patient-extraction/lab')->assertOk()
                ->assertSee('value="compare" id="voice-engine-compare" checked', false)
                ->assertSee('value="direct"', false)->assertSee('openai/gpt-4o-transcribe')->assertSee('microsoft/mai-transcribe-2')
                ->assertSee('href="/'.$other.'/poc/voice-patient-extraction/lab"', false)
                ->assertDontSee('router-test-secret')->assertDontSee('openai-test-secret')->getContent();
            $this->assertDoesNotMatchRegularExpression('/poc_compare\.[a-z_]+/', $html);
            preg_match_all('/\bid="([^"]+)"/', $html, $ids);
            $this->assertSame(count($ids[1]), count(array_unique($ids[1])));
        }
        $this->assertSame(array_keys(Arr::dot(require lang_path('fr/poc_compare.php'))), array_keys(Arr::dot(require lang_path('en/poc_compare.php'))));
    }

    public function test_two_independent_transcripts_use_identical_audio_and_extraction_contracts(): void
    {
        $a = ' Bonjour, Camille Martin, 32 ans, 1 mètre 68, 64 kilos. ';
        $b = 'Camille Martin, 32 ans, 178 centimètres, 64 kilos.';
        $this->fake(['openai/gpt-4o-transcribe' => $a, 'microsoft/mai-transcribe-2' => $b]);
        DB::shouldReceive('connection')->never();
        $audio = $this->audio();
        $bytes = file_get_contents($audio->getRealPath());
        $path = $audio->getRealPath();
        $events = $this->compare($audio);
        $complete = collect($events)->firstWhere('type', 'comparison_complete');
        $this->assertSame($a, $complete['results']['a']['transcript']);
        $this->assertSame($b, $complete['results']['b']['transcript']);
        $this->assertSame(168, $complete['results']['a']['fields']['height_cm']);
        $this->assertSame(178, $complete['results']['b']['fields']['height_cm']);
        $this->assertFileDoesNotExist($path);
        Http::assertSentCount(4);
        $requests = Http::recorded()->map(fn ($pair) => $pair[0]);
        foreach ($requests->take(2) as $request) {
            $this->assertSame('https://openrouter.ai/api/v1/audio/transcriptions', $request->url());
            $this->assertTrue($request->hasHeader('Authorization', 'Bearer router-test-secret'));
            $this->assertSame($bytes, base64_decode($request['input_audio']['data']));
            $this->assertSame('wav', $request['input_audio']['format']);
            $this->assertSame(['model', 'input_audio', 'response_format'], array_keys($request->data()));
        }
        $first = $requests[2]->data();
        $second = $requests[3]->data();
        $this->assertSame($first['instructions'], $second['instructions']);
        $this->assertSame($first['text'], $second['text']);
        $this->assertSame($first['model'], $second['model']);
        $this->assertSame($a, $first['input'][0]['content'][0]['text']);
        $this->assertSame($b, $second['input'][0]['content'][0]['text']);
        foreach ($complete['results'] as $result) {
            foreach (['transcription_ms', 'extraction_ms', 'total_ms'] as $key) {
                $this->assertIsInt($result[$key]);
                $this->assertGreaterThanOrEqual(0, $result[$key]);
            }
        }
        $metadata = collect($events)->firstWhere('type', 'comparison_metadata');
        $this->assertNotEmpty($metadata['processed_at']);
        $this->assertSame('OpenAI', $metadata['extraction_provider']);
        $this->assertStringNotContainsString('router-test-secret', json_encode($events));
        $this->assertStringNotContainsString('openai-test-secret', json_encode($events));
    }

    public function test_identical_transcripts_reuse_exactly_one_extraction_without_a_second_paid_attempt(): void
    {
        $this->fake(['openai/gpt-4o-transcribe' => 'Identical text', 'microsoft/mai-transcribe-2' => 'Identical text']);
        $complete = collect($this->compare($this->audio()))->firstWhere('type', 'comparison_complete');
        Http::assertSentCount(3);
        $this->assertSame($complete['results']['a']['fields'], $complete['results']['b']['fields']);
        $this->assertTrue($complete['results']['b']['extraction_reused']);
    }

    public function test_one_transcription_failure_does_not_abort_the_other_branch(): void
    {
        foreach ([['openai/gpt-4o-transcribe' => 429, 'microsoft/mai-transcribe-2' => 'Camille Martin'], ['openai/gpt-4o-transcribe' => 'Camille Martin', 'microsoft/mai-transcribe-2' => 404]] as $responses) {
            $this->fake($responses);
            $events = $this->compare($this->audio());
            $records = collect($events)->firstWhere('type', 'comparison_complete')['results'];
            $this->assertCount(1, array_filter($records, fn ($record) => $record['fields'] !== null));
            $this->assertCount(1, array_filter($records, fn ($record) => $record['error'] !== null));
            Http::assertSentCount(3);
        }
    }

    public function test_extraction_failure_preserves_both_transcripts_and_does_not_retry_identical_text(): void
    {
        $this->fake(['openai/gpt-4o-transcribe' => 'Identical text', 'microsoft/mai-transcribe-2' => 'Identical text'], [168], 500);
        $records = collect($this->compare($this->audio()))->firstWhere('type', 'comparison_complete')['results'];
        foreach ($records as $record) {
            $this->assertSame('Identical text', $record['transcript']);
            $this->assertNull($record['fields']);
            $this->assertNotEmpty($record['error']);
        }
        Http::assertSentCount(3);
    }

    public function test_authentication_quota_malformed_and_timeout_errors_are_safe(): void
    {
        foreach ([401, 402, 500] as $status) {
            $this->fake(['openai/gpt-4o-transcribe' => $status, 'microsoft/mai-transcribe-2' => $status]);
            $events = $this->compare($this->audio());
            $this->assertCount(2, array_filter($events, fn ($e) => $e['type'] === 'comparison_error'));
            Http::assertSentCount(2);
            $this->assertStringNotContainsString('PRIVATE', json_encode($events));
        }
        foreach ([Http::response(['unexpected' => 'body']), Http::failedConnection()] as $response) {
            Http::swap(new Factory);
            Http::preventStrayRequests();
            Http::fake(['*' => $response]);
            $events = $this->compare($this->audio());
            $this->assertCount(2, array_filter($events, fn ($e) => $e['type'] === 'comparison_error'));
        }
    }

    public function test_missing_router_key_and_invalid_engine_make_no_paid_requests(): void
    {
        config(['voice-poc.openrouter.api_key' => '']);
        $audio = $this->audio();
        $path = $audio->getRealPath();
        $this->post('/fr/poc/voice-patient-extraction/process', ['audio' => $audio, 'fictional_consent' => '1', 'engine' => 'compare'], ['Accept' => 'application/json'])->assertStatus(503);
        $this->assertFileDoesNotExist($path);
        $this->post('/fr/poc/voice-patient-extraction/process',['audio' => $this->audio(), 'fictional_consent' => '1', 'engine' => 'arbitrary'],['Accept' => 'application/json'])->assertStatus(422);
        Http::assertNothingSent();
    }
}
