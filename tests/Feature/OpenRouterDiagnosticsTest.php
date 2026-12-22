<?php

namespace Tests\Feature;

use App\Services\AI\AiPipelineException;
use App\Services\AI\OpenRouterClient;
use App\Services\AI\OpenRouterDiagnostics;
use App\Services\AI\OpenRouterTranscriptionService;
use GuzzleHttp\Exception\ConnectTimeoutException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class OpenRouterDiagnosticsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['voice-poc.openrouter.api_key' => 'private-test-key']);
        Http::preventStrayRequests();
    }

    public function test_http_responses_are_classified_without_becoming_transport_timeouts(): void
    {
        Log::spy();
        foreach ([400 => 'router_invalid_request', 422 => 'router_invalid_request', 401 => 'router_authentication', 403 => 'router_forbidden', 402 => 'router_quota', 429 => 'router_rate_limit', 404 => 'router_model', 503 => 'router_unavailable', 504 => 'router_upstream_timeout'] as $status => $reason) {
            $response = new Response(new PsrResponse($status, ['X-Generation-Id' => 'gen-safe123'], json_encode(['error' => ['code' => $status, 'type' => 'provider_error', 'message' => 'PRIVATE transcript private-test-key']])));
            try {
                app(OpenRouterClient::class)->check($response, 'openai/gpt-4o-transcribe');
                $this->fail('Expected failure');
            } catch (AiPipelineException $error) {
                $this->assertSame($reason, $error->reason);
                $this->assertSame($status, $error->diagnostics['status']);
                $this->assertSame($status, $error->diagnostics['provider_code']);
                $this->assertSame('provider_error', $error->diagnostics['error_type']);
                $this->assertSame('gen-safe123', $error->diagnostics['generation_id']);
                $this->assertStringContainsString('HTTP '.$status, $error->userMessage('en'));
                $this->assertStringNotContainsString('PRIVATE', json_encode($error->diagnostics));
            }
        }
        Log::shouldHaveReceived('warning')->withArgs(fn ($message, $data) => $message === 'OpenRouter STT failed' && ! str_contains(json_encode($data), 'private-test-key'))->times(9);
    }

    public function test_provider_diagnostics_are_allowlisted_and_audio_format_message_is_not_forwarded(): void
    {
        $response = new Response(new PsrResponse(400, ['X-Generation-Id' => 'private-test-key'], json_encode(['error' => ['code' => 'private-test-key', 'type' => 'private-test-key', 'message' => 'Invalid audio format PRIVATE transcript private-test-key']])));
        $data = OpenRouterDiagnostics::response($response, 'model');
        $this->assertSame('invalid_audio_format', $data['category']);
        $this->assertNull($data['provider_code']);
        $this->assertNull($data['error_type']);
        $this->assertNull($data['generation_id']);
        $this->assertStringNotContainsString('private-test-key', json_encode($data));
    }

    public function test_connection_dns_tls_and_timeouts_have_no_invented_http_status(): void
    {
        foreach ([7 => 'connection_failed', 6 => 'dns_failure', 60 => 'tls_failure', 28 => 'transport_timeout'] as $errno => $category) {
            $data = OpenRouterDiagnostics::transport(new ConnectionException('cURL error '.$errno.': PRIVATE Authorization secret audio'), 'model');
            $this->assertSame($category, $data['category']);
            $this->assertSame($errno, $data['curl_errno']);
            $this->assertNull($data['status']);
            $this->assertStringNotContainsString('PRIVATE', json_encode($data));
        }
        $this->assertSame('router_connection', OpenRouterDiagnostics::reason('connection_failed'));
        $cause = new ConnectTimeoutException('PRIVATE', new Request('POST', 'https://openrouter.ai'));
        $data = OpenRouterDiagnostics::transport(new ConnectionException('transport failed', 0, $cause), 'model');
        $this->assertSame('transport_timeout', $data['category']);
        $this->assertNull($data['curl_errno']);
    }

    public function test_empty_and_malformed_successes_are_distinct_and_real_cost_is_retained(): void
    {
        foreach ([['text' => ''], ['unexpected' => 'body'], ['text' => ' Fictional raw text ', 'usage' => ['cost' => 0.00012]]] as $body) {
            Http::swap(new Factory);
            Http::preventStrayRequests();
            Http::fake(['*' => Http::response($body, 200, ['X-Generation-Id' => 'gen-safe456'])]);
            $audio = UploadedFile::fake()->createWithContent('voice.wav', 'fictional bytes');
            try {
                $result = app(OpenRouterTranscriptionService::class)->transcribe($audio, 'model');
                $this->assertSame(' Fictional raw text ', $result['text']);
                $this->assertSame(200, $result['http_status']);
                $this->assertSame(0.00012, $result['usage_cost']);
            } catch (AiPipelineException $error) {
                $this->assertSame(isset($body['text']) ? 'router_empty' : 'router_response', $error->reason);
                $this->assertSame(200, $error->diagnostics['status']);
            }
            Http::assertSentCount(1);
        }
    }

    public function test_diagnostic_command_requires_fictional_acknowledgement_and_local_environment(): void
    {
        $this->artisan('poc:diagnose-transcription', ['audio' => 'not-present.wav'])->assertFailed();
        $this->productionConfiguration();
        $this->artisan('poc:diagnose-transcription', ['audio' => 'not-present.wav', '--fictional' => true])->assertFailed();
        Http::assertNothingSent();
    }

    public function test_duplicate_api_prefix_and_non_https_url_are_rejected_before_sending_credentials(): void
    {
        foreach (['http://openrouter.ai/api/v1', 'https://openrouter.ai/api/v1/api/v1', 'https://user:password@openrouter.ai/api/v1'] as $url) {
            config(['voice-poc.openrouter.base_url' => $url]);
            try {
                app(OpenRouterClient::class)->request();
                $this->fail('Expected rejected URL');
            } catch (AiPipelineException $error) {
                $this->assertSame('router_configuration', $error->reason);
            }
        }
        Http::assertNothingSent();
    }
}
