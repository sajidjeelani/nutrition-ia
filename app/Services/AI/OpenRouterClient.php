<?php

namespace App\Services\AI;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use App\Services\Security\SafeLog as Log;

final class OpenRouterClient
{
    public function request(): PendingRequest
    {
        app(AiAvailability::class)->ensureAvailable('openrouter');
        $key = config('voice-poc.openrouter.api_key');
        $url = config('voice-poc.openrouter.base_url');
        if (! is_string($key) || trim($key) === '') {
            throw new AiPipelineException('router_configuration', 503);
        }
        // Do not follow redirects with a credential-bearing request.
        if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https' || parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_QUERY) !== null || parse_url($url, PHP_URL_FRAGMENT) !== null || preg_match('~(/api/v1).*/api/v1~', $url)) {
            throw new AiPipelineException('router_configuration', 503);
        }

        return Http::baseUrl(rtrim($url, '/'))->withToken($key)->acceptJson()->asJson()
            ->withoutRedirecting()->connectTimeout(config('voice-poc.connect_timeout'))->timeout(config('voice-poc.timeout'));
    }

    public function check(Response $response, string $model): void
    {
        if ($response->successful()) {
            return;
        }
        $diagnostics = OpenRouterDiagnostics::response($response, $model);
        Log::warning('OpenRouter STT failed', $diagnostics);
        throw new AiPipelineException(OpenRouterDiagnostics::reason($diagnostics['category']), 502, $diagnostics);
    }
}
