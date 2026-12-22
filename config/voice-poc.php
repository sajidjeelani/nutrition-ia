<?php

return [
    'ffmpeg_binary' => env('POC_FFMPEG_BINARY', PHP_OS_FAMILY === 'Windows' ? storage_path('tools/ffmpeg.exe') : 'ffmpeg'),
    'primary_provider' => env('POC_PRIMARY_TRANSCRIPTION_PROVIDER', 'openrouter'),
    'primary_model' => env('POC_PRIMARY_TRANSCRIPTION_MODEL', 'microsoft/mai-transcribe-2'),
    'api_key' => env('OPENAI_API_KEY', ''),
    'transcription_model' => env('OPENAI_TRANSCRIPTION_MODEL', 'gpt-4o-transcribe'),
    'extraction_model' => env('OPENAI_EXTRACTION_MODEL', 'gpt-6-luna'),
    'openrouter' => [
        'api_key' => env('OPENROUTER_API_KEY', ''),
        'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
        'models' => [
            'a' => env('OPENROUTER_TRANSCRIPTION_MODEL_A', 'openai/gpt-4o-transcribe'),
            'b' => env('OPENROUTER_TRANSCRIPTION_MODEL_B', 'microsoft/mai-transcribe-2'),
        ],
    ],
    'connect_timeout' => max(3, min(30, (int) env('POC_AI_CONNECT_TIMEOUT', 10))),
    'timeout' => max(10, min(180, (int) env('POC_AI_REQUEST_TIMEOUT', 90))),
    'max_recording_seconds' => max(60, min(3600, (int) env('POC_MAX_RECORDING_SECONDS', 1800))),
    'max_upload_kb' => 8192,
    'extensions' => ['mp3', 'mp4', 'mpeg', 'mpga', 'm4a', 'wav', 'webm'],
    'mime_types' => ['audio/mpeg', 'audio/mp3', 'audio/mp4', 'audio/x-m4a', 'video/mp4', 'audio/wav', 'audio/wave', 'audio/x-wav', 'audio/vnd.wave', 'audio/webm', 'video/webm', 'video/mpeg'],
];
