<?php

return [
    'audit' => ['status' => 'development_policy', 'days' => env('AUDIT_RETENTION_DAYS', 180), 'legal_review' => 'required', 'cleanup' => 'manual_command_only'],
    'security_logs' => ['status' => 'development_policy', 'days' => 14, 'legal_review' => 'required', 'cleanup' => 'configure_rotating_logs'],
    'temporary_audio' => ['status' => 'temporary_only', 'days' => null, 'legal_review' => 'required', 'cleanup' => 'request_finally_and_os_temp_lifecycle'],
    'invitation_hashes' => ['status' => 'development_policy', 'days' => 30, 'legal_review' => 'required', 'cleanup' => 'manual_minimization_command_only'],
    'sessions' => ['status' => 'configured_idle_lifetime', 'minutes' => env('SESSION_LIFETIME', 120), 'legal_review' => 'required', 'cleanup' => 'session_driver_lifecycle'],
    'clinical_records' => ['status' => 'legal_review_required', 'days' => null, 'legal_review' => 'required', 'cleanup' => 'none'],
    'nutrition_plans' => ['status' => 'legal_review_required', 'days' => null, 'legal_review' => 'required', 'cleanup' => 'none'],
    'clinical_documents' => ['status' => 'legal_review_required', 'days' => null, 'legal_review' => 'required', 'cleanup' => 'none'],
    'privacy_requests' => ['status' => 'legal_review_required', 'days' => null, 'legal_review' => 'required', 'cleanup' => 'none'],
];
