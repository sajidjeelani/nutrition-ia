<?php

namespace App\Services\AI;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use App\Services\Security\SafeLog as Log;

final class OpenAiClient
{
    public function request(): PendingRequest
    {
        app(AiAvailability::class)->ensureAvailable('openai');
        $key = config('voice-poc.api_key');
        if (! is_string($key) || trim($key) === '') {
            throw new AiPipelineException('configuration', 503);
        }

        // No automatic retries: a timeout could follow a billable successful request.
        return Http::baseUrl('https://api.openai.com/v1')->withoutRedirecting()
            ->withToken($key)->acceptJson()
            ->connectTimeout(config('voice-poc.connect_timeout'))
            ->timeout(config('voice-poc.timeout'));
    }

    public function check(Response $response, string $stage): void
    {
        if ($response->successful()) {
            return;
        }
        Log::warning('Voice POC upstream failure', ['stage' => $stage, 'status' => $response->status()]);
        throw new AiPipelineException(match ($response->status()) {
            401, 403 => 'authentication',
            429 => 'rate_limit',
            default => $stage.'_failed',
        });
    }
}
