<?php

return [
    // Config-cache safe: production/staging are off unless explicitly enabled.
    'enabled' => env('AI_ENABLED', in_array(env('APP_ENV', 'production'), ['local', 'testing'], true)),
    // Documentary approvals must be backed by the signed release review, never inferred from a key.
    'providers' => [
        'openai' => env('AI_OPENAI_STATUS', 'NOT REVIEWED'),
        'openrouter' => env('AI_OPENROUTER_STATUS', 'DEVELOPMENT ONLY'),
    ],
];
