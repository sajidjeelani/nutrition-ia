<?php
return [
    'enabled' => env('ACCOUNT_MAIL_ENABLED', false),
    'provider' => env('ACCOUNT_MAIL_PROVIDER', 'scaleway'),
    'status' => env('MAIL_PROVIDER_STATUS', 'not_approved'),
    'sender_verified' => env('MAIL_SENDER_VERIFIED', false),
    'verification_minutes' => 60,
];
