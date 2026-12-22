<?php

return [
    'development_routes' => env('SEVE_DEVELOPMENT_ROUTES', in_array(env('APP_ENV', 'production'), ['local', 'testing'], true)),
    'invitation_sender' => env('SEVE_INVITATION_SENDER', in_array(env('APP_ENV', 'production'), ['local', 'testing'], true) ? 'development' : 'disabled'),
    'https_required' => env('SEVE_HTTPS_REQUIRED', ! in_array(env('APP_ENV', 'production'), ['local', 'testing'], true)),
    'audit_hash_key' => env('SECURITY_AUDIT_HASH_KEY', env('APP_KEY')),
    'audit_enabled' => true,
    'provider_mock' => env('SEVE_PROVIDER_MOCK', false),
    'patient_password_min' => 8,
];
