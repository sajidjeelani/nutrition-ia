<?php

namespace App\Services\AI;

use RuntimeException;

final class AiPipelineException extends RuntimeException
{
    public function __construct(public readonly string $reason, public readonly int $httpStatus = 502, public readonly array $diagnostics = [])
    {
        // Only safe, fixed codes. Never include upstream bodies, keys or transcripts.
        parent::__construct($reason);
    }

    public function userMessage(string $locale): string
    {
        $text = trans('poc_voice.errors.'.$this->reason, [], $locale);
        if (isset($this->diagnostics['status'])) {
            $text .= ' (HTTP '.(int) $this->diagnostics['status'].')';
        }

        return $text;
    }
}
