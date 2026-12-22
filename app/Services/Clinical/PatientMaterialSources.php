<?php

namespace App\Services\Clinical;

use App\Models\ClinicalDocument;
use App\Models\NutritionPlan;

final class PatientMaterialSources
{
    public function planProjection(NutritionPlan $plan): array
    {
        $data = app(NutritionPlanStore::class)->snapshot($plan)['plan'];
        $fields = ['plan_title', 'plan_summary', 'primary_goals', 'dietary_preferences', 'allergies_and_intolerances', 'foods_to_prioritize', 'foods_or_patterns_to_limit', 'hydration_guidance', 'meal_structure', 'daily_notes', 'monitoring_items', 'follow_up', 'education_text', 'meal_days'];
        $result = array_intersect_key($data, array_flip($fields));
        $result['shared_note'] = $plan->patient_visible_notes ? ($data['practitioner_notes'] ?? null) : null;
        foreach ($result['meal_days'] as &$day) {
            unset($day['_id']);
            foreach ($day['meals'] as &$meal) {
                $meal = array_intersect_key($meal, array_flip(['meal_type', 'title', 'description', 'ingredients', 'portion_guidance', 'preparation_steps', 'notes']));
                foreach ($meal['ingredients'] as &$ingredient) {
                    unset($ingredient['_id']);
                }unset($ingredient);
            }unset($meal);
        }unset($day);

        return $result;
    }

    public function sections(NutritionPlan|ClinicalDocument $source): array
    {
        if ($source instanceof ClinicalDocument) {
            if (! $source->patient_copy || ! in_array($source->document_type, ['nutrition_care_plan', 'consultation_summary'], true)) {
                return [];
            }

return $source->sections()->where('patient_visible', true)->where('section_key', '!=', 'practitioner_notes')->get()->filter(fn ($s) => trim($s->content ?? '') !== '')->mapWithKeys(fn ($s) => ['document.'.$s->section_key => $s->content])->all();
        }
        if ($source->status !== 'approved') {
            return [];
        }$plan = $this->planProjection($source);
        $sections = [];
        foreach (['plan_summary', 'primary_goals', 'dietary_preferences', 'allergies_and_intolerances', 'foods_to_prioritize', 'foods_or_patterns_to_limit', 'hydration_guidance', 'meal_structure', 'daily_notes', 'monitoring_items', 'follow_up', 'shared_note', 'education_text'] as $key) {
            if (is_string($plan[$key] ?? null) && trim($plan[$key]) !== '') {
                $sections[$key] = $plan[$key];
            }
        }
        foreach ($plan['meal_days'] as $d => $day) {
            foreach ($day['meals'] as $m => $meal) {
                foreach (['description', 'portion_guidance', 'notes'] as $key) {
                    if (is_string($meal[$key] ?? null) && trim($meal[$key]) !== '') {
                        $sections["meal.$d.$m.$key"] = $meal[$key];
                    }
                }foreach ($meal['preparation_steps'] as $i => $step) {
                    if (trim($step) !== '') {
                        $sections["meal.$d.$m.preparation_$i"] = $step;
                    }
                }
            }
        }

        return $sections;
    }

    public function type(NutritionPlan|ClinicalDocument $source): string
    {
        return $source instanceof NutritionPlan ? 'nutrition_plan' : 'clinical_document';
    }

    public function documentProjection(ClinicalDocument $source): array
    {
        return ['title' => $source->title, 'date' => $source->document_date?->format('Y-m-d'), 'patient_name' => $source->patient->full_name, 'closing' => $source->closing, 'sections' => $source->sections()->where('patient_visible', true)->where('section_key', '!=', 'practitioner_notes')->get()->map(fn ($s) => ['key' => $s->section_key, 'heading' => $s->heading, 'content' => $s->content ?? ''])->all()];
    }
}
