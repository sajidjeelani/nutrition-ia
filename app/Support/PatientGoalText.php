<?php

namespace App\Support;

final class PatientGoalText
{
    /** Present familiar third-person draft wording without changing the approved record. */
    public static function forPatient(string $text): string
    {
        $text = trim($text);

        $text = preg_replace('/^The patient reports wanting to\s+/iu', trans('portal.goal_reported_want', [], 'en'), $text);
        $text = preg_replace('/^The patient wants to\s+/iu', trans('portal.goal_want', [], 'en'), $text);
        $text = preg_replace('/\s+and asks whether\b/iu', trans('portal.goal_asked_whether', [], 'en'), $text);
        $text = preg_replace('/\bimprove overall health\b/iu', 'improve your overall health', $text);
        $text = preg_replace('/\bNo weight-loss goal is established here\./iu', trans('portal.goal_weight_not_set', [], 'en'), $text);

        $text = preg_replace('/^(?:Le patient|La patiente) (?:indique|déclare) (?:souhaiter|vouloir)\s+/iu', trans('portal.goal_reported_want', [], 'fr'), $text);
        $text = preg_replace('/^(?:Le patient|La patiente) souhaite\s+/iu', trans('portal.goal_want', [], 'fr'), $text);

        return $text;
    }
}
