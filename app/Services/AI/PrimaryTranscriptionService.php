<?php

namespace App\Services\AI;

use Illuminate\Http\UploadedFile;

final class PrimaryTranscriptionService
{
    public function __construct(private OpenRouterTranscriptionService $router, private AudioTranscriptionService $direct) {}

    public function transcribe(UploadedFile $audio): array
    {
        $provider = config('voice-poc.primary_provider');
        $model = config('voice-poc.primary_model');
        if (! in_array($provider, ['openrouter', 'openai'], true) || ! is_string($model) || trim($model) === '') {
            throw new AiPipelineException('configuration', 503);
        }

        return $provider === 'openrouter' ? $this->router->transcribe($audio, $model) : $this->direct->transcribe($audio, $model);
    }
}
