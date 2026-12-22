<?php

namespace App\Services\Privacy;

use App\Models\DataRightsRequest;
use App\Models\Patient;
use App\Services\Clinical\PatientMaterialSources;
use Illuminate\Support\Facades\DB;

final class ExportBuilder
{
    public function build(Patient $patient, array $categories): array
    {
        abort_if(! $categories || array_diff($categories, ExportRegistry::ALLOWED), 422);
        $bounded = ['check_ins' => ['meal_check_ins', 'goal_check_ins', 'daily_check_ins'], 'goals' => ['nutrition_goals'], 'approved_plans' => ['nutrition_plans'], 'patient_documents' => ['clinical_documents'], 'consents' => ['consultation_consents'], 'privacy_history' => ['data_rights_requests']];
        foreach ($categories as $category) {
            foreach ($bounded[$category] ?? [] as $table) {
                abort_if(DB::table($table)->where('practice_id', $patient->practice_id)->where('patient_id', $patient->id)->count() > config('privacy.max_records_per_category'), 422, __('privacy.export_too_large'));
            }
        }
        $output = [];
        foreach ($categories as $category) {
            $output[$category] = match ($category) {
                'profile' => $patient->user?->only(['name', 'email', 'locale']),
                'demographics' => $patient->only(['first_name', 'last_name', 'date_of_birth', 'email', 'phone', 'preferred_language']),
                'check_ins' => collect(['meals' => 'meal_check_ins', 'goals' => 'goal_check_ins', 'daily' => 'daily_check_ins'])->mapWithKeys(fn ($table, $key) => [$key => DB::table($table)->where('practice_id', $patient->practice_id)->where('patient_id', $patient->id)->orderBy('check_in_date')->get(['check_in_date', 'status', 'note'])->map(fn ($row) => (array) $row)->all()])->all(),
                'goals' => $patient->nutritionPlans()->where('status', 'approved')->get()->flatMap(fn ($p) => $p->goals()->where('practice_id', $patient->practice_id)->where('patient_id', $patient->id)->get(['content'])->pluck('content'))->values()->all(),
                'approved_plans' => $patient->nutritionPlans()->where('status', 'approved')->get()->map(function ($plan) {
                    $value = app(PatientMaterialSources::class)->planProjection($plan);
                    unset($value['shared_note']);

                    return ['approved_at' => $plan->approved_at?->toIso8601String(), 'locale' => $plan->locale, 'content' => $value];
                })->all(),
                'patient_documents' => $patient->clinicalDocuments()->where('status', 'approved')->where('patient_copy', true)->whereIn('document_type', ['nutrition_care_plan', 'consultation_summary'])->get()->map(fn ($d) => app(PatientMaterialSources::class)->documentProjection($d))->all(),
                'consents' => DB::table('consultation_consents')->where('practice_id', $patient->practice_id)->where('patient_id', $patient->id)->orderBy('recorded_at')->get(['consent_type', 'status', 'recorded_at', 'withdrawn_at'])->map(fn ($v) => (array) $v)->all(),
                'privacy_history' => DataRightsRequest::where('practice_id', $patient->practice_id)->where('patient_id', $patient->id)->get()->map(fn ($r) => ['reference' => $r->public_id, 'type' => $r->type, 'status' => $r->status, 'requested_at' => $r->requested_at?->toIso8601String(), 'decision' => $r->decision, 'reason_code' => $r->decision_reason_code])->all(),
            };
        }

        return ['export_version' => 1, 'generated_at' => now()->toIso8601String(), 'practice' => ['name' => $patient->practice->name], 'patient' => ['reference' => $patient->public_id], 'categories' => $output, 'scope' => __('privacy.export_scope'), 'review_required' => ExportRegistry::REVIEW_REQUIRED];
    }
}
