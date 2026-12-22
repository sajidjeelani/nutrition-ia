<?php

return [
    'actions' => [
        'privacy.request_submitted','privacy.request_viewed','privacy.request_assigned','privacy.identity_verified','privacy.request_updated','privacy.decision_recorded','privacy.export_generated','privacy.export_downloaded','privacy.account_closed','privacy.request_completed','privacy.request_cancelled','privacy.support_viewed',
        'security.mfa_enrollment_started','security.mfa_enabled','security.mfa_disabled','security.mfa_recovery_used','security.mfa_recovery_regenerated','security.mfa_device_trusted','security.mfa_trusted_device_used','security.mfa_trusted_devices_revoked', 'team.invitation_created', 'team.invitation_revoked', 'team.invitation_accepted', 'team.invitation_delivery_queued', 'team.invitation_delivery_failed',
        'authentication.password_reset_requested','authentication.password_reset_completed','account.email_verification_sent','account.email_verified','mail.security_notification_queued','mail.security_notification_failed',
        'authentication.login_success', 'authentication.login_failed', 'authentication.logout', 'practice.selected',
        'patient.view', 'patient.created', 'patient.updated', 'patient.archived', 'patient.deleted',
        'consultation.view', 'consultation.started', 'consultation.saved', 'consultation.completed',
        'nutrition_plan.view', 'nutrition_plan.saved', 'nutrition_plan.approved',
        'nutrition.ingredient_match_set', 'nutrition.ingredient_match_removed', 'nutrition.quantity_changed', 'nutrition.snapshot_created',
        'checkin.view', 'checkin.created', 'checkin.updated',
        'clinical_document.view', 'clinical_document.saved', 'clinical_document.approved', 'clinical_document.print_preview',
        'health_literacy.view', 'health_literacy.saved',
        'patient_portal.invitation_created', 'patient_portal.invitation_revoked', 'patient_portal.invitation_expired',
        'patient_portal.activated', 'patient_portal.suspended', 'patient_portal.reactivated',
        'account.password_changed', 'account.updated', 'membership.changed', 'practice.updated',
        'recording_consent.obtained', 'recording_consent.withdrawn',
    ],
];
