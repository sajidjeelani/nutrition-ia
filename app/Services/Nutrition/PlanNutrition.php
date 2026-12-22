<?php

namespace App\Services\Nutrition;

use App\Models\NutritionPlan;
use App\Models\NutritionPlanIngredient;
use App\Models\NutritionPlanSnapshot;
use App\Models\Practitioner;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

final class PlanNutrition
{
    public const SCHEMA_VERSION = 1;

    private const SUMMARY = [
        '328' => 'energy', '25000' => 'protein', '31000' => 'carbohydrates',
        '40000' => 'fat', '34100' => 'fibre',
    ];

    public function __construct(private NutritionCatalog $catalog, private NutritionCalculator $calculator) {}

    public function applyMatch(NutritionPlanIngredient $item, array $choice, Collection $references): void
    {
        $foodId = isset($choice['food_id']) ? (int) $choice['food_id'] : null;
        $grams = $choice['grams'] ?? null;
        $food = $references->get($foodId);
        if (($foodId !== null && (! $food || ($foodId !== $item->nutrition_food_id && $food->active_source !== 'ciqual')))
            || ($grams !== null && (! $food || ! NutritionCalculator::validGrams($grams)))) {
            throw ValidationException::withMessages(['matches' => __('plan_nutrition.invalid_match')]);
        }

        $item->nutrition_food_id = $foodId;
        $item->quantity_grams = $grams === null ? null : str_replace(',', '.', $grams);
        $item->amount_text = $choice['amount_text'] ?? null;
        $item->matching_status = $food === null ? 'unmatched' : ($grams === null ? 'review_required' : 'matched');
        $item->matching_method = $food === null ? null : 'manual_search';
    }

    public function choice(object $food, ?string $grams = null, ?string $amountText = null): array
    {
        return [
            'food_id' => (int) $food->id, 'grams' => $grams, 'amount_text' => $amountText,
            'label' => $this->catalog->label($food), 'group' => $this->catalog->label($food, 'group'),
            'code' => $food->source_code, 'version' => $food->version,
        ];
    }

    public function editorChoices(NutritionPlan $plan): array
    {
        $ingredients = $plan->days->flatMap->meals->flatMap->ingredients;
        $references = $this->catalog->references($ingredients->pluck('nutrition_food_id')->filter()->unique()->values()->all());

        return $ingredients->mapWithKeys(fn ($item) => [
            $item->public_id => $references->has($item->nutrition_food_id)
                ? $this->choice($references->get($item->nutrition_food_id), $item->quantity_grams, $item->amount_text)
                : ['food_id' => null, 'grams' => null, 'amount_text' => $item->amount_text],
        ])->all();
    }

    public function draft(NutritionPlan $plan): array
    {
        $payload = $this->calculate($plan);

        return $payload['summary'] + ['days' => $payload['days']];
    }

    public function approve(NutritionPlan $plan, Practitioner $approver): void
    {
        $payload = $this->calculate($plan);
        $snapshot = $plan->nutritionSnapshots()->make();
        $snapshot->forceFill([
            'practice_id' => $plan->practice_id, 'patient_id' => $plan->patient_id,
            'plan_version' => $plan->version, 'approved_at' => $plan->approved_at, 'approved_by' => $approver->id,
            'schema_version' => self::SCHEMA_VERSION, 'engine_version' => NutritionCalculator::ENGINE_VERSION,
            'payload' => $payload,
        ]);
        $snapshot->snapshot_hash = $this->hash($snapshot);
        $snapshot->saveOrFail();

        $references = collect($payload['ingredients'])->whereNotNull('food_id')->unique('food_id')->map(fn ($item) => [
            'snapshot_id' => $snapshot->id, 'dataset_id' => $item['dataset_id'], 'food_id' => $item['food_id'],
        ]);
        foreach ($references->chunk(150) as $batch) {
            DB::table('nutrition_plan_snapshot_foods')->insert($batch->values()->all());
        }
        app(AuditLogger::class)->record('nutrition.snapshot_created', $snapshot);
    }

    public function approved(NutritionPlan $plan, bool $patient = false): ?array
    {
        if ($plan->status !== 'approved') {
            return null;
        }
        $snapshot = $plan->nutritionSnapshots()->where('plan_version', $plan->version)
            ->where('practice_id', $plan->practice_id)->where('patient_id', $plan->patient_id)->first();
        if (! $snapshot || $snapshot->schema_version !== self::SCHEMA_VERSION
            || ! hash_equals($snapshot->snapshot_hash, $this->hash($snapshot))) {
            return null;
        }
        $summary = $snapshot->payload['summary'];
        if (! $patient) {
            return $summary + ['days' => $snapshot->payload['days']];
        }

        // Only the five key nutrients and public release attribution leave this service for the portal.
        return [
            'coverage' => $summary['coverage'], 'count' => $summary['count'], 'matched' => $summary['matched'],
            'releases' => array_map(fn ($release) => [
                'version' => $release['version'], 'attribution' => $release['attribution'],
                'totals' => array_values(array_map(
                    fn ($row) => array_intersect_key($row, array_flip(['summary_key', 'known_total', 'unit', 'coverage', 'quantified'])),
                    array_filter($release['totals'], fn ($row) => $row['summary_key'] !== null),
                )),
            ], $summary['releases']),
        ];
    }

    public function hash(NutritionPlanSnapshot $snapshot): string
    {
        $content = [
            'schema_version' => $snapshot->schema_version, 'engine_version' => $snapshot->engine_version,
            'plan_id' => (int) $snapshot->nutrition_plan_id, 'practice_id' => (int) $snapshot->practice_id,
            'patient_id' => (int) $snapshot->patient_id, 'plan_version' => $snapshot->plan_version,
            'approved_by' => (int) $snapshot->approved_by, 'approved_at' => $snapshot->approved_at->toISOString(),
            'payload' => $snapshot->payload,
        ];

        return hash('sha256', json_encode($this->canonical($content), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function canonical(array $value): array
    {
        if (! array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        return array_map(fn ($entry) => is_array($entry) ? $this->canonical($entry) : $entry, $value);
    }

    private function calculate(NutritionPlan $plan): array
    {
        $plan->loadMissing('days.meals.ingredients');
        $items = $plan->days->flatMap->meals->flatMap->ingredients;
        $references = $this->catalog->references($items->pluck('nutrition_food_id')->filter()->unique()->values()->all());
        $mealsByRelease = $releases = $ingredients = $counts = [];
        foreach ($plan->days as $day) {
            foreach ($day->meals as $meal) {
                $counts[$meal->public_id] = $meal->ingredients->count();
                foreach ($meal->ingredients as $item) {
                    $food = $references->get($item->nutrition_food_id);
                    if ($item->nutrition_food_id !== null && ! $food) {
                        throw new LogicException('Missing plan ingredient reference.');
                    }
                    if ($food) {
                        $releases[$food->dataset_id] ??= [
                            'dataset_id' => (int) $food->dataset_id, 'name' => $food->dataset_name,
                            'version' => $food->version, 'checksum' => $food->source_checksum,
                            'basis_grams' => (int) $food->basis_grams, 'attribution' => $food->attribution,
                        ];
                        if ($item->quantity_grams !== null) {
                            $mealsByRelease[$food->dataset_id][$meal->public_id][] = ['food' => $food->source_code, 'grams' => $item->quantity_grams];
                        }
                    }
                    $ingredients[] = [
                        'day' => $day->public_id, 'meal' => $meal->public_id, 'ingredient' => $item->public_id,
                        'name' => $item->name, 'amount' => $item->getRawOriginal('amount') === null ? null : (string) $item->getRawOriginal('amount'),
                        'amount_text' => $item->amount_text, 'unit' => $item->unit, 'grams' => $item->quantity_grams,
                        'status' => $item->matching_status, 'method' => $item->matching_method,
                        'food_id' => $food ? (int) $food->id : null, 'food_code' => $food?->source_code,
                        'name_fr' => $food?->name_fr, 'name_en' => $food?->name_en,
                        'dataset_id' => $food ? (int) $food->dataset_id : null,
                    ];
                }
            }
        }
        ksort($releases);
        $results = [];
        foreach ($mealsByRelease as $datasetId => $meals) {
            $results[$datasetId] = $this->calculator->calculateMeals($datasetId, $meals);
        }
        $days = [];
        foreach ($plan->days as $day) {
            $meals = $day->meals->map(fn ($meal) => [
                'id' => $meal->public_id, 'title' => $meal->content['title'],
                'summary' => $this->summarize([$meal->public_id => $counts[$meal->public_id]], $releases, $results),
            ])->all();
            $days[] = [
                'id' => $day->public_id, 'number' => $day->day_number, 'meals' => $meals,
                'summary' => $this->summarize(array_intersect_key($counts, array_column($meals, 'id', 'id')), $releases, $results),
            ];
        }

        return [
            'datasets' => array_values($releases), 'ingredients' => $ingredients, 'days' => $days,
            'summary' => $this->summarize($counts, $releases, $results),
        ];
    }

    private function summarize(array $meals, array $releases, array $results): array
    {
        $count = array_sum($meals);
        $matched = 0;
        $coverage = 'not_available';
        $summaries = [];
        foreach ($releases as $id => $release) {
            $totals = [];
            $releaseMatched = 0;
            foreach (array_intersect_key($results[$id] ?? [], $meals) as $result) {
                $releaseMatched += $result['totals'][0]['ingredient_count'] ?? 0;
                foreach ($result['totals'] as $row) {
                    $code = $row['source_code'];
                    $totals[$code] ??= [
                        'id' => (int) $row['id'], 'code' => $code, 'name_fr' => $row['name_fr'], 'name_en' => $row['name_en'],
                        'unit' => $row['unit'], 'summary_key' => self::SUMMARY[$code] ?? null,
                        'known_total' => null, 'quantified' => 0,
                    ];
                    if ($row['known_total'] !== null) {
                        $total = &$totals[$code];
                        $total['known_total'] = NutritionCalculator::trimDecimal(bcadd($total['known_total'] ?? '0', $row['known_total'], NutritionCalculator::RESULT_SCALE));
                        $total['quantified'] += $row['quantified_count'];
                        unset($total);
                    }
                }
            }
            foreach ($totals as &$row) {
                $row['coverage'] = $row['quantified'] === 0 ? 'not_available' : ($row['quantified'] === $count ? 'complete' : 'partial');
            }
            unset($row);
            if ($releaseMatched > 0) {
                $matched += $releaseMatched;
                $summaries[] = $release + ['totals' => array_values($totals)];
            }
        }
        $rows = array_merge(...array_column($summaries, 'totals'));
        if (array_filter($rows, fn ($row) => $row['known_total'] !== null)) {
            $coverage = array_filter($rows, fn ($row) => $row['coverage'] !== 'complete') ? 'partial' : 'complete';
        }

        return ['coverage' => $coverage, 'count' => $count, 'matched' => $matched, 'releases' => $summaries];
    }
}
