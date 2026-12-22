<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Factory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VoicePatientWebDemoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['voice-poc.api_key' => 'secret-openai', 'voice-poc.openrouter.api_key' => 'secret-router', 'cache.default' => 'array']);
        Http::preventStrayRequests();
    }

    private function audio(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('fictional.wav', 'RIFF'.pack('V', 1636).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16).'data'.pack('V', 1600).str_repeat("\0", 1600));
    }

    private function fakePipeline(int $failedBranches = 0): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        $stt = 0;
        Http::fake(function ($request) use ($failedBranches, &$stt) {
            if (str_starts_with($request->url(), 'https://openrouter.ai/')) {
                $stt++;

                return $stt <= $failedBranches ? Http::response(['error' => ['code' => 503, 'message' => 'secret-router private content']], 503)
                    : Http::response(['text' => ' Fictional transcript '.$stt.' ', 'usage' => ['cost' => 0.0003]], 200);
            }
            if (str_ends_with($request->url(), '/audio/transcriptions')) {
                return Http::response(['text' => ' Direct fictional transcript ']);
            }

            return Http::response(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode(['first_name' => 'Jordan', 'last_name' => 'Example', 'age' => 41, 'height_cm' => 175, 'weight_kg' => 72, 'missing_fields' => [], 'warnings' => []])]]]]]);
        });
    }

    public function test_json_browser_upload_uses_the_same_live_service_contract_and_cleans_temp_audio(): void
    {
        $this->fakePipeline();
        DB::shouldReceive('connection')->never();
        $audio = $this->audio();
        $path = $audio->getRealPath();
        $response = $this->post('/fr/poc/voice-patient-extraction/process', ['audio' => $audio, 'engine' => 'compare', 'response_mode' => 'json', 'fictional_consent' => '1'], ['Accept' => 'application/json'])->assertOk()->assertHeader('content-type', 'application/json');
        $response->assertDontSee('secret-openai')->assertDontSee('secret-router');
        $this->assertFileDoesNotExist($path);
        $events = collect($response->json('events'));
        $complete = $events->firstWhere('type', 'comparison_complete');
        $this->assertSame(' Fictional transcript 1 ', $complete['results']['a']['transcript']);
        $this->assertSame(' Fictional transcript 2 ', $complete['results']['b']['transcript']);
        foreach ($complete['results'] as $result) {
            $this->assertSame('Jordan', $result['fields']['first_name']);
            $this->assertSame(175, $result['fields']['height_cm']);
            $this->assertSame(200, $result['http_status']);
            $this->assertSame(0.0003, $result['usage_cost']);
            $this->assertIsInt($result['transcription_ms']);
            $this->assertIsInt($result['extraction_ms']);
        }
        Http::assertSentCount(4);
        $requests = Http::recorded()->map(fn ($pair) => $pair[0]);
        $this->assertSame('https://openrouter.ai/api/v1/audio/transcriptions', $requests[0]->url());
        $this->assertSame($requests[2]['text'], $requests[3]['text']);
        $this->assertSame($requests[2]['instructions'], $requests[3]['instructions']);
    }

    public function test_json_partial_and_both_failed_results_are_preserved_without_extraction_fabrication(): void
    {
        foreach ([1, 2] as $failed) {
            $this->fakePipeline($failed);
            $response = $this->post('/en/poc/voice-patient-extraction/process', ['audio' => $this->audio(), 'engine' => 'compare', 'response_mode' => 'json', 'fictional_consent' => '1'], ['Accept' => 'application/json'])->assertOk();
            $results = collect($response->json('events'))->firstWhere('type', 'comparison_complete')['results'];
            $this->assertCount(2 - $failed, array_filter($results, fn ($result) => $result['fields'] !== null));
            $this->assertSame(503, $results['a']['http_status']);
            $this->assertNull($results['a']['transcript']);
            $this->assertStringContainsString('HTTP 503', $results['a']['error']);
            $response->assertDontSee('secret-router');
            Http::assertSentCount(2 + (2 - $failed));
        }
    }

    public function test_direct_openai_also_works_with_the_browser_json_transport(): void
    {
        $this->fakePipeline();
        $response = $this->post('/en/poc/voice-patient-extraction/process', ['audio' => $this->audio(), 'engine' => 'direct', 'response_mode' => 'json', 'fictional_consent' => '1'], ['Accept' => 'application/json'])->assertOk();
        $events = collect($response->json('events'));
        $this->assertSame(' Direct fictional transcript ', $events->firstWhere('type', 'transcript')['text']);
        $this->assertSame('Jordan', $events->firstWhere('type', 'result')['fields']['first_name']);
        Http::assertSentCount(2);
        Http::assertNotSent(fn ($request) => str_starts_with($request->url(), 'https://openrouter.ai'));
    }

    public function test_both_locales_render_visible_transcript_fields_summary_and_use_no_patient_submission_form(): void
    {
        foreach (['fr', 'en'] as $locale) {
            $html = $this->get('/'.$locale.'/poc/voice-patient-extraction/lab')->assertOk()->getContent();
            foreach (['data-demo-empty', 'data-waiting', 'data-detection-summary', 'data-branch-transcript', 'data-branch-cost', 'data-branch-http', 'data-branch-metric="extraction_time"'] as $marker) {
                $this->assertStringContainsString($marker, $html);
            }
            $this->assertStringContainsString('data-comparison-results hidden', $html);
            foreach (['a', 'b'] as $slot) {
                foreach (['first_name', 'last_name', 'age', 'height_cm', 'weight_kg'] as $field) {
                    $this->assertStringContainsString('id="comparison-'.$slot.'-'.$field.'"', $html);
                }
            }
            preg_match_all('/<input[^>]*data-comparison-field[^>]*>/', $html, $inputs);
            foreach ($inputs[0] as $input) {
                $this->assertStringNotContainsString('name=',$input);
            }
            $this->assertStringNotContainsString('poc_compare.',$html);
        }
    }
}
