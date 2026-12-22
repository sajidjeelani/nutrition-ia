<?php

namespace App\Console\Commands;

use App\Models\NutritionPlanSnapshot;
use App\Services\Nutrition\PlanNutrition;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class CheckNutritionSnapshots extends Command
{
    protected $signature = 'nutrition:snapshots-check';

    protected $description = 'Check approved nutrition snapshot hashes and reference identities without displaying clinical data';

    public function handle(PlanNutrition $nutrition): int
    {
        if (! Schema::hasTable('nutrition_plan_snapshots')) {
            $this->error('Nutrition snapshot migration is pending.');

            return self::FAILURE;
        }

        $counts = ['snapshots' => 0, 'hash mismatches' => 0, 'orphan snapshots' => 0, 'invalid datasets' => 0, 'invalid foods' => 0, 'invalid constituents' => 0];
        foreach (NutritionPlanSnapshot::query()->lazyById() as $snapshot) {
            $counts['snapshots']++;
            if ($snapshot->schema_version !== PlanNutrition::SCHEMA_VERSION
                || ! hash_equals($snapshot->snapshot_hash, $nutrition->hash($snapshot))) {
                $counts['hash mismatches']++;
                continue;
            }
            $plan = DB::table('nutrition_plans')->where('id', $snapshot->nutrition_plan_id)
                ->where('practice_id', $snapshot->practice_id)->where('patient_id', $snapshot->patient_id)->first(['version', 'status']);
            if (! $plan || $snapshot->plan_version > $plan->version
                || ($snapshot->plan_version === $plan->version && $plan->status !== 'approved')) {
                $counts['orphan snapshots']++;
            }
            $this->checkReferences($snapshot, $counts);
        }

        foreach ($counts as $label => $count) {
            $this->line("$label: $count");
        }
        unset($counts['snapshots']);

        return array_sum($counts) === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function checkReferences(NutritionPlanSnapshot $snapshot, array &$counts): void
    {
        $payload = $snapshot->payload;
        $datasets = DB::table('nutrition_datasets')->where('source', 'ciqual')
            ->whereIn('id', array_column($payload['datasets'], 'dataset_id'))->get()->keyBy('id');
        foreach ($payload['datasets'] as $release) {
            $dataset = $datasets->get($release['dataset_id']);
            if (! $dataset || $dataset->version !== $release['version'] || $dataset->source_checksum !== $release['checksum']
                || (int) $dataset->basis_grams !== $release['basis_grams']) {
                $counts['invalid datasets']++;
            }
        }
        $foods = DB::table('nutrition_plan_snapshot_foods as ref')->join('nutrition_foods as food', 'food.id', '=', 'ref.food_id')
            ->where('ref.snapshot_id', $snapshot->id)->get(['ref.food_id', 'ref.dataset_id', 'food.source_code'])->keyBy('food_id');
        $items = collect($payload['ingredients'])->whereNotNull('food_id')->unique('food_id');
        foreach ($items as $item) {
            $food = $foods->get($item['food_id']);
            if (! $food || (int) $food->dataset_id !== $item['dataset_id'] || $food->source_code !== $item['food_code']) {
                $counts['invalid foods']++;
            }
        }
        $counts['invalid foods'] += $foods->keys()->diff($items->pluck('food_id'))->count();

        $constituents = DB::table('nutrition_constituents')->whereIn('dataset_id', $datasets->keys())
            ->get(['id', 'dataset_id', 'source_code', 'unit'])->keyBy('id');
        $summaries = collect([$payload['summary']]);
        foreach ($payload['days'] as $day) {
            $summaries->push($day['summary'], ...array_column($day['meals'], 'summary'));
        }
        foreach ($summaries as $summary) {
            foreach ($summary['releases'] as $release) {
                foreach ($release['totals'] as $row) {
                    $constituent = $constituents->get($row['id']);
                    if (! $constituent || (int) $constituent->dataset_id !== $release['dataset_id']
                        || $constituent->source_code !== $row['code'] || $constituent->unit !== $row['unit']) {
                        $counts['invalid constituents']++;
                    }
                }
            }
        }
    }
}
