<?php
return [
    'staff_required' => env('STAFF_MFA_REQUIRED', ! in_array(env('APP_ENV', 'production'), ['local', 'testing'], true)),
    'verified_email_required' => env('STAFF_VERIFIED_EMAIL_REQUIRED', ! in_array(env('APP_ENV', 'production'), ['local', 'testing'], true)),
    'pending_seconds' => 600,
    'password_seconds' => 900,
    // "Trust this browser": skip the second factor on a browser that already passed it. 0 disables the feature.
    // ProductionSafety rejects windows longer than 30 days.
    'trusted_device_days' => (int) env('MFA_TRUSTED_DEVICE_DAYS', 30),
    'trusted_device_cookie' => 'seve_trusted_device',
    'trusted_device_limit' => 10,
];
