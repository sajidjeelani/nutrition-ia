<?php

namespace App\Services\Privacy;

final class ExportRegistry
{
    public const ALLOWED = ['profile', 'demographics', 'check_ins', 'goals', 'approved_plans', 'patient_documents', 'consents', 'privacy_history'];

    public const REVIEW_REQUIRED = ['internal_notes', 'unapproved_documents', 'transcripts', 'raw_documentation', 'full_professional_record', 'third_party_data'];
}
