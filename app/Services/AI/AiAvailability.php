<?php

namespace App\Services\AI;

final class AiAvailability
{
    public function ensureAvailable(?string $provider = null): void
    {
        if (config('ai.enabled') !== true) {
            throw new AiPipelineException('ai_unavailable', 503);
        }

        if ($provider !== null && ! app()->environment('local', 'testing')
            && config('ai.providers.'.$provider) !== 'APPROVED') {
            throw new AiPipelineException('ai_unavailable', 503);
        }
    }
}
