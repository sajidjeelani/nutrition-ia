<?php

return [
    // Diagnostics only: these declarations do not provision or certify infrastructure.
    'canonical_host' => env('PRODUCTION_CANONICAL_HOST'),
    'hosting_region' => env('PRODUCTION_HOSTING_REGION'),
    'secret_management' => env('PRODUCTION_SECRET_MANAGEMENT', false),
    'backup_verified_at' => env('PRODUCTION_BACKUP_VERIFIED_AT'),
    'restore_verified_at' => env('PRODUCTION_RESTORE_VERIFIED_AT'),
    'monitoring_ready' => env('PRODUCTION_MONITORING_READY', false),
];
