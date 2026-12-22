<?php

return [
    'contact_name' => env('PRIVACY_CONTACT_NAME', ''),
    'contact_email' => env('PRIVACY_CONTACT_EMAIL', ''),
    'contact_required' => (bool) env('PRIVACY_CONTACT_REQUIRED', false),
    'export_hours' => (int) env('PRIVACY_EXPORT_HOURS', 24),
    'shared_storage_reviewed' => (bool) env('PRIVACY_SHARED_STORAGE_REVIEWED', false),
    'max_records_per_category' => 500,
    'max_export_bytes' => 5000000,
    'link_minutes' => 10,
    'confirmation_seconds' => 300,
    'requests_per_hour' => 12,
    'exports_per_hour' => 12,
    // Evidence retention remains null in the existing config/retention.php register.
];
