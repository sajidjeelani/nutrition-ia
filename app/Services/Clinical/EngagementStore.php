<?php

namespace App\Services\Clinical;

use App\Models\DailyCheckIn;
use App\Models\GoalCheckIn;
use App\Models\MealCheckIn;
use App\Models\NutritionPlan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EngagementStore
{
    public function day(NutritionPlan $plan, string $date)
    {
        $timezone = $plan->patient->practice->timezone;
        $today = CarbonImmutable::today($timezone);
        $chosen = CarbonImmutable::createFromFormat('!Y-m-d', $date, $timezone);
        $start = CarbonImmutable::parse($plan->starts_on, $timezone);
        $number = (int) $start->diffInDays($chosen, false) + 1;
        if ($chosen->gt($today) || $number < 1 || ! $day = $plan->days()->where('day_number', $number)->with('meals.ingredients')->first()) {
            throw ValidationException::withMessages(['date' => __('stored_plan.date_invalid')]);
        }

return $day;
    }

    public function save(NutritionPlan $plan, array $data): void
    {
        DB::transaction(function () use ($plan, $data) {
            $plan = NutritionPlan::whereKey($plan->id)->lockForUpdate()->firstOrFail();
            abort_unless($plan->status === 'approved', 409);
            $day = $this->day($plan, $data['date']);
            $owner = ['practice_id' => $plan->practice_id, 'patient_id' => $plan->patient_id, 'nutrition_plan_id' => $plan->id, 'check_in_date' => $data['date']];
            foreach ($data['meals'] ?? [] as $entry) {
                $meal = $day->meals->firstWhere('public_id', $entry['id']);
                if (! $meal) {
                    $this->invalid();
                }$this->upsert(MealCheckIn::class, $owner + ['nutrition_plan_meal_id' => $meal->id], $entry);
            }
            foreach ($data['goals'] ?? [] as $entry) {
                $goal = $plan->goals()->where('public_id', $entry['id'])->first();
                if (! $goal) {
                    $this->invalid();
                }$this->upsert(GoalCheckIn::class, $owner + ['nutrition_goal_id' => $goal->id], $entry);
            }
            if (isset($data['daily'])) {
                $this->upsert(DailyCheckIn::class, $owner, $data['daily']);
            }
        });
    }

    private function upsert(string $class, array $owner, array $entry): void
    {
        $keys = $owner;
        unset($keys['check_in_date']);
        $row = $class::where($keys)->whereDate('check_in_date', $owner['check_in_date'])->first() ?? new $class;
        $row->forceFill($owner);
        $row->fill(['status' => $entry['status'], 'note' => $entry['note'] ?? null]);
        $row->save();
    }

    private function invalid(): never
    {
        throw ValidationException::withMessages(['check_in' => __('stored_plan.invalid_checkin')]);
    }
}
