<?php

namespace App\Services\Clinical;

use App\Models\Consultation;

final class SimpleConsultationSummary
{
    public function compose(Consultation $consultation, string $locale): string
    {
        $consultation->loadMissing(['patient', 'transcript', 'documentation']);
        $patient = $consultation->patient;
        $transcript = trim($consultation->transcript?->content ?? '');
        $lines = [__('simple_document.patient_name', ['name' => $patient->full_name], $locale)];

        if ($patient->date_of_birth) {
            $date = $consultation->started_at ?? now();
            $lines[] = __('simple_document.age_recorded', ['age' => $patient->date_of_birth->diffInYears($date)], $locale);
        } elseif (preg_match('/\b(?:I am|I\x27m|my age is|aged?)\s+(\d{1,3})\s*(?:years? old|years?)\b/i', $transcript, $match)
            || preg_match('/\bj[\x27’]ai\s+(\d{1,3})\s+ans\b/iu', $transcript, $match)) {
            $lines[] = __('simple_document.age_reported', ['age' => $match[1]], $locale);
        }
        if (preg_match('/\b(?:height\s+(?:is\s+)?(?:about\s+)?|I am\s+about\s+)(\d{1,3})\s*(?:foot|feet|ft)\s*(\d{1,2})?\s*(?:inch(?:es)?|in)?\b/i', $transcript, $match)) {
            $lines[] = __('simple_document.height_reported', ['height' => $match[1].' ft'.(isset($match[2]) && $match[2] !== '' ? ' '.$match[2].' in' : '')], $locale);
        } elseif (preg_match('/\bheight\s+(?:is\s+)?(?:about\s+)?(\d{2,3}(?:[.,]\d{1,2})?)\s*(cm|centimet(?:er|re)s?|m|met(?:er|re)s?)\b/i', $transcript, $match)
            || preg_match('/\bje mesure\s+(\d{1,3}(?:[.,]\d{1,2})?)\s*(cm|centimètres?|m|mètres?)\b/iu', $transcript, $match)) {
            $lines[] = __('simple_document.height_reported', ['height' => $match[1].' '.$match[2]], $locale);
        }
        if (preg_match('/\b(?:weight\s+(?:(?:is|of)\s+)?(?:(?:about|around)\s+)?|weigh\s+(?:(?:about|around)\s+)?)(\d{2,3}(?:[.,]\d{1,2})?)\s*(kg|kilograms?|kilos?)\b/i', $transcript, $match)
            || preg_match('/\bje pèse\s+(?:environ\s+)?(\d{2,3}(?:[.,]\d{1,2})?)\s*(kg|kilogrammes?|kilos?)\b/iu', $transcript, $match)) {
            $lines[] = __('simple_document.weight_reported', ['weight' => $match[1].' kg'], $locale);
        }

        $documentation = $consultation->documentation;
        $content = $documentation && $documentation->status !== 'needs_review' ? ($documentation->content ?? []) : [];
        $parts = [];
        foreach (['reason_for_visit', 'consultation_summary', 'patient_reported_concerns', 'diet_history', 'dietary_patterns', 'food_preferences', 'allergies_and_intolerances', 'anthropometrics', 'physical_activity', 'nutrition_goals', 'agreed_actions', 'follow_up'] as $key) {
            $value = $key === 'reason_for_visit' ? $consultation->reason_for_visit : ($content[$key] ?? null);
            if (is_string($value) && trim($value) !== '') {
                $parts[] = trim($value);
            }
        }
        if (!$parts && $transcript !== '') {
            $parts[] = __('simple_document.transcript_label', [], $locale)."\n".$transcript;
        }

        return mb_substr(implode("\n", $lines).($parts ? "\n\n".implode("\n\n", array_unique($parts)) : ''), 0, 4000);
    }
}
