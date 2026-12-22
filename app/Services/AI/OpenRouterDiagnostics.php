<?php

namespace App\Services\AI;

use GuzzleHttp\Exception\ConnectTimeoutException;
use GuzzleHttp\Exception\ResponseTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;

/** Closed diagnostic vocabulary: never forward provider messages, requests or headers. */
final class OpenRouterDiagnostics
{
    private const TYPES = ['invalid_audio_format', 'unsupported_audio_format', 'invalid_request', 'invalid_request_error', 'authentication_error', 'permission_denied', 'forbidden', 'insufficient_quota', 'rate_limit_error', 'model_not_found', 'model_unavailable', 'provider_error', 'server_error', 'unprocessable_entity'];

    public static function response(Response $response, string $model, ?string $category = null): array
    {
        $code = $response->json('error.code');
        $type = $response->json('error.type', $response->json('error.metadata.type', $response->json('error.metadata.provider_error.type')));
        $id = $response->header('X-Generation-Id');

        return [
            'model' => $model, 'status' => $response->status(),
            'provider_code' => is_int($code) || (is_string($code) && preg_match('/^\d{3}$/D', $code)) ? (int) $code : (in_array($code, self::TYPES, true) ? $code : null),
            'error_type' => in_array($type, self::TYPES, true) ? $type : null,
            'category' => $category ?? self::httpCategory($response),
            'generation_id' => is_string($id) && preg_match('/^gen-[A-Za-z0-9_-]{1,100}$/D', $id) ? $id : null,
        ];
    }

    public static function httpCategory(Response $response): string
    {
        // Inspect only to map to a fixed category; never retain or log the message.
        $message = $response->json('error.message');
        if (in_array($response->status(), [400, 422], true) && is_string($message)
            && preg_match('/(?:invalid|unsupported) audio format/i', $message)) {
            return 'invalid_audio_format';
        }

        return match ($response->status()) {
            401 => 'authentication', 403 => 'forbidden', 402 => 'quota', 429 => 'rate_limit',
            400, 422 => 'invalid_request', 404 => 'model_unavailable', 408, 504, 524 => 'upstream_timeout',
            500, 502, 503, 529 => 'provider_unavailable', 413 => 'payload_too_large',
            default => 'http_error',
        };
    }

    public static function transport(ConnectionException $error, string $model): array
    {
        $errno = null;
        $typedTimeout = false;
        for ($cause = $error; $cause; $cause = $cause->getPrevious()) {
            $typedTimeout = $typedTimeout || $cause instanceof ConnectTimeoutException || $cause instanceof ResponseTimeoutException;
            // Guzzle versions differ: support structured context and current cURL message codes.
            if (method_exists($cause, 'getHandlerContext')) {
                $errno ??= $cause->getHandlerContext()['errno'] ?? null;
            }
            if ($errno === null && preg_match('/cURL error (\d+):/', $cause->getMessage(), $match)) {
                $errno = (int) $match[1];
            }
        }
        $category = $typedTimeout ? 'transport_timeout' : match ($errno) {
            28 => 'transport_timeout', 5, 6 => 'dns_failure', 7 => 'connection_failed',
            35, 51, 58, 60, 77, 83, 90, 91 => 'tls_failure',
            default => 'connection_failed',
        };

        return ['model' => $model, 'status' => null, 'provider_code' => null, 'error_type' => null, 'generation_id' => null, 'category' => $category, 'curl_errno' => $errno];
    }

    public static function reason(string $category): string
    {
        return match ($category) {
            'authentication' => 'router_authentication', 'forbidden' => 'router_forbidden',
            'quota' => 'router_quota', 'rate_limit' => 'router_rate_limit',
            'invalid_request' => 'router_invalid_request', 'invalid_audio_format' => 'router_invalid_audio',
            'model_unavailable' => 'router_model', 'provider_unavailable' => 'router_unavailable',
            'upstream_timeout' => 'router_upstream_timeout', 'transport_timeout' => 'router_timeout',
            'dns_failure' => 'router_dns', 'tls_failure' => 'router_tls', 'connection_failed' => 'router_connection',
            'payload_too_large' => 'router_payload', 'empty_transcript' => 'router_empty',
            default => 'router_response',
        };
    }
}
