<?php

namespace App\Services\Clinical;

use App\Models\Consultation;
use App\Models\NutritionGoal;
use App\Models\NutritionPlan;
use App\Models\NutritionPlanDay;
use App\Models\NutritionPlanIngredient;
use App\Models\NutritionPlanMeal;
use App\Services\AI\AiPipelineException;
use App\Services\AI\NutritionPlanService;
use App\Services\Audit\AuditLogger;
use App\Services\Nutrition\NutritionCatalog;
use App\Services\Nutrition\PlanNutrition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class NutritionPlanStore
{
    public function __construct(private PlanNutrition $nutrition, private NutritionCatalog $catalog, private AuditLogger $audit) {}

    public function save(Consultation $consultation, array $input, ?NutritionPlan $record = null): NutritionPlan
    {
        return DB::transaction(function () use ($consultation, $input, $record) {
            $practitioner = app(CurrentPractitioner::class)->resolve();
            abort_unless($practitioner->practice_id === $consultation->practice_id, 404);
            abort_unless($consultation->saved_at, 422, __('stored_plan.consultation_required'));
            if ($record) {
                $record = NutritionPlan::whereKey($record->id)->lockForUpdate()->firstOrFail();
                abort_unless($record->consultation_id === $consultation->id && $record->practice_id === $consultation->practice_id, 404);
                abort_unless($record->status === 'draft', 409, __('stored_plan.read_only'));
                abort_unless($record->version === (int) ($input['version'] ?? -1), 409, __('stored_plan.conflict'));
            }
            abort_if($consultation->patient()->lockForUpdate()->firstOrFail()->archived_at, 409);
            $plan = $input['plan'] ?? null;
            $states = $input['states'] ?? null;
            $goals = $input['goal_ids'] ?? [];
            if (! is_array($plan) || ! is_array($states) || ! is_array($goals)) {
                $this->invalid();
            }
            $clean = $this->validatedPlan($plan);
            if (! filled($clean['plan_title'])) {
                $clean['plan_title'] = trans('nutrition_plan.title', [], $input['locale']);
            } elseif (mb_strlen($clean['plan_title']) > 180) {
                $this->invalid();
            }
            if (count($states) !== count($plan['meal_days'])) {
                $this->invalid();
            }
            $texts = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $plan['primary_goals'] ?? '')), fn ($v) => $v !== ''));
            if (count($texts) > 20 || count($goals) !== count($texts)) {
                $this->invalid();
            }
            $content = array_intersect_key($clean, array_flip(NutritionPlanService::FIELDS));
            unset($content['primary_goals']);
            if (! $record) {
                $record = new NutritionPlan(['content' => $content, 'locale' => $input['locale'], 'patient_visible_notes' => $input['patient_visible_notes']]);
                $record->public_id = $input['public_id'];
                $record->practice_id = $consultation->practice_id;
                $record->patient_id = $consultation->patient_id;
                $record->consultation_id = $consultation->id;
                $record->practitioner_id = $practitioner->id;
                $record->status = 'draft';
                $record->version = 0;
            }
            $record->fill(['content' => $content, 'locale' => $input['locale'], 'patient_visible_notes' => $input['patient_visible_notes']]);
            $record->version++;
            $record->save();
            $dayIds = [];
            $mealIds = [];
            $ingredientIds = [];
            $goalIds = [];
            $seen = [];
            $matches = $input['matches'] ?? [];
            $references = $this->catalog->references(array_values(array_unique(array_filter(array_column($matches, 'food_id')))));
            $previousDay = 0;
            foreach ($plan['meal_days'] as $d => $day) {
                if ($day['day'] <= $previousDay) {
                    $this->invalid();
                }$previousDay = $day['day'];
                $dayRecord = $this->child($record->days(), $day['_id'] ?? null, NutritionPlanDay::class, $seen);
                if ($dayRecord->exists && $dayRecord->day_number !== $day['day']) {
                    $this->invalid();
                }
                $this->own($dayRecord, $record);
                $dayRecord->day_number = $day['day'];
                $dayRecord->save();
                $dayIds[] = $dayRecord->id;
                if (! isset($states[$d]) || ! is_array($states[$d]) || count($states[$d]) !== count($day['meals'])) {
                    $this->invalid();
                }$types = [];
                foreach ($day['meals'] as $m => $meal) {
                    if (in_array($meal['meal_type'], $types, true)) {
                        $this->invalid();
                    }$types[] = $meal['meal_type'];
                    $state = $states[$d][$m] ?? null;
                    if (! is_array($state) || array_diff(array_keys($state), ['reviewed', 'needs_changes', 'reasons']) || ! is_bool($state['reviewed'] ?? null) || ! is_bool($state['needs_changes'] ?? null) || ! is_array($state['reasons'] ?? null) || count($state['reasons']) > 10) {
                        $this->invalid();
                    }foreach ($state['reasons'] as $reason) {
                        if (! is_string($reason) || mb_strlen($reason) > 80) {
                            $this->invalid();
                        }
                    }
                    $mealRecord = $this->child($dayRecord->meals(), $meal['_id'] ?? null, NutritionPlanMeal::class, $seen);
                    $this->own($mealRecord, $record);
                    $mealRecord->nutrition_plan_day_id = $dayRecord->id;
                    $mealContent = $clean['meal_days'][$d]['meals'][$m];
                    unset($mealContent['ingredients']);
                    $mealRecord->fill(['position' => $m, 'content' => $mealContent, 'reviewed' => $state['reviewed'] && ! $state['needs_changes'], 'needs_changes' => $state['needs_changes'], 'review_reasons' => $state['reasons']]);
                    $mealRecord->save();
                    $mealIds[] = $mealRecord->id;
                    foreach ($meal['ingredients'] as $i => $ingredient) {
                        $item = $this->child($mealRecord->ingredients(), $ingredient['_id'] ?? null, NutritionPlanIngredient::class, $seen);
                        $this->own($item, $record);
                        $item->nutrition_plan_meal_id = $mealRecord->id;
                        $item->fill(array_intersect_key($ingredient, array_flip(['name', 'amount', 'unit'])) + ['position' => $i]);
                        if (isset($matches[$item->public_id])) {
                            $this->nutrition->applyMatch($item, $matches[$item->public_id], $references);
                            unset($matches[$item->public_id]);
                        }
                        $item->save();
                        if ($item->wasChanged('nutrition_food_id') || ($item->wasRecentlyCreated && $item->nutrition_food_id !== null)) {
                            $this->audit->record($item->nutrition_food_id === null ? 'nutrition.ingredient_match_removed' : 'nutrition.ingredient_match_set', $item);
                        } elseif ($item->wasChanged('quantity_grams')) {
                            $this->audit->record('nutrition.quantity_changed', $item);
                        }
                        $ingredientIds[] = $item->id;
                    }
                }
            }
            if ($matches !== []) {
                $this->invalid();
            }
            foreach ($texts as $index => $text) {
                $goal = $this->child($record->goals(), $goals[$index] ?? null, NutritionGoal::class, $seen);
                $this->own($goal, $record);
                $goal->fill(['content' => $text, 'position' => $index]);
                $goal->save();
                $goalIds[] = $goal->id;
            }
            // Draft-only reconciliation preserves submitted identities; approved plans cannot enter this path.
            $removed = NutritionPlanIngredient::where('nutrition_plan_id', $record->id)->whereNotIn('id', $ingredientIds);
            foreach ((clone $removed)->whereNotNull('nutrition_food_id')->get() as $item) {
                $this->audit->record('nutrition.ingredient_match_removed', $item);
            }
            $removed->delete();
            $record->meals()->whereNotIn('id', $mealIds)->delete();
            $record->days()->whereNotIn('id', $dayIds)->delete();
            $record->goals()->whereNotIn('id', $goalIds)->delete();

            return $record->fresh(['days.meals.ingredients', 'goals']);
        });
    }

    public function approve(NutritionPlan $plan, int $version): void
    {
        DB::transaction(function () use ($plan, $version) {
            $plan = NutritionPlan::whereKey($plan->id)->lockForUpdate()->with(['days.meals.ingredients', 'goals'])->firstOrFail();
            abort_unless($plan->version === $version, 409, __('stored_plan.conflict'));
            abort_unless($plan->status === 'draft', 409, __('stored_plan.read_only'));
            abort_if($plan->patient()->lockForUpdate()->firstOrFail()->archived_at, 409);
            $meals = $plan->days->flatMap->meals;
            if ($meals->isEmpty() || $meals->contains(fn ($m) => ! $m->reviewed || $m->needs_changes || ! trim($m->content['title'] ?? ''))) {
                throw ValidationException::withMessages(['review' => __('stored_plan.review_required')]);
            }
            $approver = app(CurrentPractitioner::class)->resolve();
            abort_unless($approver->practice_id === $plan->practice_id, 404);
            $plan->status = 'approved';
            $plan->approved_at = now();
            $plan->starts_on = now($approver->practice->timezone)->toDateString();
            $plan->version++;
            $plan->save();
            $this->nutrition->approve($plan, $approver);
        });
    }

    public function preview(array $input, ?NutritionPlan $record): array
    {
        $this->validatedPlan($input['plan']);
        $saved = $record?->days->flatMap->meals->keyBy('public_id') ?? collect();
        $matches = $input['matches'] ?? [];
        $references = $this->catalog->references(array_values(array_unique(array_filter(array_column($matches, 'food_id')))));
        $days = collect();
        $seen = [];
        foreach ($input['plan']['meal_days'] as $day) {
            $dayRecord = new NutritionPlanDay;
            $dayRecord->public_id = $day['_id'] ?? '';
            $dayRecord->day_number = $day['day'];
            $meals = collect();
            foreach ($day['meals'] as $meal) {
                $mealRecord = new NutritionPlanMeal;
                $mealRecord->public_id = $meal['_id'] ?? '';
                if (! Str::isUuid($mealRecord->public_id) || isset($seen[$mealRecord->public_id])) {
                    $this->invalid();
                }
                $seen[$mealRecord->public_id] = true;
                $mealRecord->content = ['title' => $meal['title']];
                $savedMeal = $saved->get($mealRecord->public_id);
                $savedItems = $savedMeal?->ingredients->keyBy('public_id') ?? collect();
                $items = collect();
                foreach ($meal['ingredients'] as $ingredient) {
                    $id = $ingredient['_id'] ?? '';
                    if (! is_string($id) || ! Str::isUuid($id) || isset($seen[$id])) {
                        $this->invalid();
                    }
                    $seen[$id] = true;
                    $item = $savedItems->get($id)?->replicate() ?? new NutritionPlanIngredient;
                    $item->public_id = $id;
                    $item->fill(array_intersect_key($ingredient, array_flip(['name', 'amount', 'unit'])));
                    if (isset($matches[$id])) {
                        $this->nutrition->applyMatch($item, $matches[$id], $references);
                        unset($matches[$id]);
                    }
                    $items->push($item);
                }
                $mealRecord->setRelation('ingredients', $items);
                $meals->push($mealRecord);
            }
            $dayRecord->setRelation('meals', $meals);
            $days->push($dayRecord);
        }
        if ($matches !== []) {
            $this->invalid();
        }

        return $this->nutrition->draft((new NutritionPlan)->setRelation('days', $days));
    }

    public function snapshot(NutritionPlan $record): array
    {
        $record->loadMissing(['days.meals.ingredients', 'goals']);
        $states = [];
        $days = [];
        foreach ($record->days as $d => $day) {
            $meals = [];
            $states[$d] = [];
            foreach ($day->meals as $meal) {
                $meals[] = $meal->content + ['_id' => $meal->public_id, 'ingredients' => $meal->ingredients->map(fn ($i) => ['_id' => $i->public_id, 'name' => $i->name, 'amount' => $i->amount, 'unit' => $i->unit])->all()];
                $states[$d][] = ['reviewed' => $meal->reviewed, 'needs_changes' => $meal->needs_changes, 'reasons' => $meal->review_reasons];
            }$days[] = ['_id' => $day->public_id, 'day' => $day->day_number, 'meals' => $meals];
        }

        return ['public_id' => $record->public_id, 'version' => $record->version, 'status' => $record->status, 'locale' => $record->locale, 'patient_visible_notes' => $record->patient_visible_notes, 'goal_ids' => $record->goals->pluck('public_id')->all(), 'plan' => $record->content + ['primary_goals' => $record->goals->pluck('content')->implode("\n"), 'meal_days' => $days], 'states' => $states];
    }

    public function cleanPlan(array $plan): array
    {
        foreach ($plan as $key => $value) {
            if ($key === '_id') {
                unset($plan[$key]);
            } elseif (is_array($value)) {
                $plan[$key] = $this->cleanPlan($value);
            }
        }

        return $plan;
    }

    private function validatedPlan(array $plan): array
    {
        $clean = $this->cleanPlan($plan);
        $schema = NutritionPlanService::schema(config('nutrition-plan.max_days'));
        unset($schema['properties']['field_evidence']);
        $schema['required'] = array_values(array_diff($schema['required'], ['field_evidence']));
        try {
            NutritionPlanService::validateValue($clean, $schema);
        } catch (AiPipelineException) {
            $this->invalid();
        }

        return $clean;
    }

    private function child($relation, mixed $publicId, string $class, array &$seen)
    {
        if (! is_string($publicId) || ! Str::isUuid($publicId) || isset($seen[$publicId])) {
            $this->invalid();
        }$seen[$publicId] = true;
        $child = $relation->where('public_id', $publicId)->first();
        if (! $child && $class::where('public_id', $publicId)->exists()) {
            $this->invalid();
        }$child ??= new $class;
        $child->public_id = $publicId;

        return $child;
    }

    private function own($child, NutritionPlan $plan): void
    {
        $child->practice_id = $plan->practice_id;
        $child->patient_id = $plan->patient_id;
        $child->nutrition_plan_id = $plan->id;
    }

    private function invalid(): never
    {
        throw ValidationException::withMessages(['plan' => __('stored_plan.invalid')]);
    }
}
