<?php

namespace App\Http\Controllers\Clinical;

use App\Http\Controllers\Controller;
use App\Services\Clinical\CurrentPractitioner;
use App\Services\Clinical\EngagementStore;
use App\Services\Clinical\NutritionPlanStore;
use Illuminate\Http\Request;

final class StoredEngagementController extends Controller
{
    public function __construct(private CurrentPractitioner $context, private EngagementStore $store) {}

    private function resolve(string $patient, string $plan)
    {
        $patient = $this->context->patient($patient);
        $plan = $this->context->plan($plan);
        abort_unless($plan->patient_id === $patient->id && $plan->status === 'approved', 404);

        return $plan;
    }

    public function show(Request $r, string $locale, string $patient, string $plan)
    {
        $plan = $this->resolve($patient, $plan);
        $data = $r->validate(['date' => ['sometimes', 'date_format:Y-m-d']]);
        $today = now($this->context->resolve()->practice->timezone)->toDateString();
        $end = $plan->starts_on->copy()->addDays($plan->days->max('day_number') - 1)->toDateString();
        $date = $data['date'] ?? (($today >= $plan->starts_on->format('Y-m-d') && $today <= $end) ? $today : $plan->starts_on->format('Y-m-d'));
        $day = $this->store->day($plan, $date);
        $projection = app(NutritionPlanStore::class)->snapshot($plan);
        $projection['plan'] = array_intersect_key($projection['plan'], array_flip(['plan_title', 'plan_summary', 'primary_goals', 'dietary_preferences', 'allergies_and_intolerances', 'foods_to_prioritize', 'foods_or_patterns_to_limit', 'hydration_guidance', 'meal_structure', 'daily_notes', 'monitoring_items', 'follow_up', 'meal_days']));
        if ($plan->patient_visible_notes) {
            $projection['plan']['practitioner_notes'] = $plan->content['practitioner_notes'] ?? null;
        }
        foreach ($projection['plan']['meal_days'] as &$d) {
            unset($d['_id']);
            foreach ($d['meals'] as &$m) {
                unset($m['_id'],$m['evidence'],$m['nutrition']);
                foreach ($m['ingredients'] as &$i) {
                    unset($i['_id']);
                }unset($i);
            }unset($m);
        }unset($d);
        $lastDate = $plan->starts_on->copy()->addDays($plan->days->max('day_number') - 1)->min(now($this->context->resolve()->practice->timezone))->format('Y-m-d');

        return view('clinical.engagement.show', ['plan' => $plan, 'day' => $day, 'date' => $date, 'snapshot' => $projection, 'meals' => $plan->mealCheckIns()->whereDate('check_in_date', $date)->get()->keyBy('nutrition_plan_meal_id'), 'goals' => $plan->goalCheckIns()->whereDate('check_in_date', $date)->get()->keyBy('nutrition_goal_id'), 'lastDate' => $lastDate, 'daily' => $plan->dailyCheckIns()->whereDate('check_in_date', $date)->first()]);
    }

    public function save(Request $r, string $locale, string $patient, string $plan)
    {
        $plan = $this->resolve($patient, $plan);
        $data = $r->validate(['date' => ['required', 'date_format:Y-m-d'], 'meals' => ['sometimes', 'array', 'max:6'], 'meals.*' => ['array:id,status,note'], 'meals.*.id' => ['required', 'uuid', 'distinct'], 'meals.*.status' => ['required', 'in:not_yet,completed,partial,skipped'], 'meals.*.note' => ['nullable', 'string', 'max:500'], 'goals' => ['sometimes', 'array', 'max:20'], 'goals.*' => ['array:id,status,note'], 'goals.*.id' => ['required', 'uuid', 'distinct'], 'goals.*.status' => ['required', 'in:unmarked,on_track,working,help'], 'goals.*.note' => ['nullable', 'string', 'max:500'], 'daily' => ['sometimes', 'array:status,note'], 'daily.status' => ['required_with:daily', 'in:unmarked,great,okay,difficult'], 'daily.note' => ['nullable', 'string', 'max:500'], 'practice_id' => ['prohibited'], 'patient_id' => ['prohibited']]);
        $this->store->save($plan, $data);

        return redirect()->route('clinical.engagement.show', ['locale' => $locale, 'patient' => $patient, 'plan' => $plan, 'date' => $data['date']])->with('clinical_status',__('stored_plan.checkins_saved'));
    }
}
