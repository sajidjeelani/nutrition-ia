<?php

namespace App\Services\AI;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use App\Services\Security\SafeLog as Log;

final class OpenRouterTranscriptionService
{
    public function __construct(private OpenRouterClient $client, private TranscriptionAudioNormalizer $normalizer) {}

    public function transcribe(UploadedFile $audio, string $model): array
    {
        $started = hrtime(true);
        $bytes = file_get_contents($audio->getRealPath());
        if ($bytes === false || $bytes === '') {
            throw new AiPipelineException('upload', 422);
        }
        $format = strtolower($audio->getClientOriginalExtension());
        if (in_array($format, ['mpeg', 'mpga'], true)) {
            $format = 'mp3';
        }
        $prepared = $this->normalizer->prepare($bytes, $format, $model);
        try {
            // Preserve supported uploads; normalize incompatible containers before one provider request.
            $response = $this->client->request()->post('/audio/transcriptions', [
                'model' => $model,
                'input_audio' => ['data' => base64_encode($prepared['bytes']), 'format' => $prepared['format']],
                'response_format' => 'json',
            ]);
            $this->client->check($response, $model);
            $text = $response->json('text');
            if (! is_string($text) || trim($text) === '' || mb_strlen($text) > 50000) {
                $category = is_string($text) && trim($text) === '' ? 'empty_transcript' : 'malformed_response';
                $diagnostics = OpenRouterDiagnostics::response($response, $model, $category);
                Log::warning('OpenRouter STT failed', $diagnostics);
                throw new AiPipelineException(OpenRouterDiagnostics::reason($category), 502, $diagnostics);
            }
            $cost = $response->json('usage.cost');

            return ['text' => $text, 'model' => $model, 'provider' => 'OpenRouter',
                'http_status' => $response->status(), 'generation_id' => OpenRouterDiagnostics::response($response, $model)['generation_id'],
                'usage_cost' => (is_int($cost) || is_float($cost)) && is_finite((float) $cost) && $cost >= 0 ? $cost : null,
                'milliseconds' => (int) round((hrtime(true) - $started) / 1e6)];
        } catch (ConnectionException $error) {
            $diagnostics = OpenRouterDiagnostics::transport($error, $model);
            Log::warning('OpenRouter STT failed', $diagnostics);
            throw new AiPipelineException(OpenRouterDiagnostics::reason($diagnostics['category']), 502, $diagnostics);
        }
    }
}
