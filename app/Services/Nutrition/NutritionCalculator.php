<?php

namespace App\Services\Nutrition;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class NutritionCalculator
{
    public const MAX_INGREDIENTS = 20;

    public const GRAMS_PATTERN = '/\A[0-9]{1,4}(?:[.,][0-9]{1,3})?\z/';

    public const ENGINE_VERSION = 'ciqual-calculator-v1';
    public const RESULT_SCALE = 14;

    public function calculate(int $datasetId, array $ingredients): array
    {
        return $this->calculateMeals($datasetId, [$ingredients])[0];
    }

    /** Load one release's reference values once, even when a plan has many meals. */
    public function calculateMeals(int $datasetId, array $meals): array
    {
        $codes = [];
        foreach ($meals as $ingredients) {
            if ($ingredients === [] || count($ingredients) > self::MAX_INGREDIENTS) {
                throw new InvalidArgumentException('Invalid number of ingredients.');
            }
            foreach ($ingredients as $entry) {
                $codes[$entry['food']] = true;
            }
        }
        $dataset = DB::table('nutrition_datasets')->where('source', 'ciqual')->where('id', $datasetId)->first();
        if (! $dataset || (int) $dataset->basis_grams !== 100) {
            throw new InvalidArgumentException('Unsupported dataset calculation basis.');
        }
        $foods = DB::table('nutrition_foods')->where('dataset_id', $datasetId)
            ->whereIn('source_code', array_keys($codes))->pluck('id', 'source_code');
        $constituents = DB::table('nutrition_constituents')->where('dataset_id', $datasetId)
            ->orderByDesc('key_nutrient')->orderBy('source_code')->get();
        $values = DB::table('nutrition_food_values')->where('dataset_id', $datasetId)->whereIn('food_id', $foods->values())
            ->get(['food_id', 'constituent_id', 'status', 'amount_scaled'])->groupBy('constituent_id')
            ->map(fn ($rows) => $rows->keyBy('food_id'));

        return array_map(fn ($ingredients) => $this->totals($dataset, $ingredients, $foods, $constituents, $values), $meals);
    }

    private function totals($dataset, array $ingredients, $foods, $constituents, $values): array
    {
        $grams = [];
        foreach ($ingredients as $entry) {
            $amount = str_replace(',', '.', (string) $entry['grams']);
            if (! isset($foods[$entry['food']]) || ! self::validGrams($amount)) {
                throw new InvalidArgumentException('Unknown food or invalid gram quantity.');
            }
            $grams[] = ['id' => $foods[$entry['food']], 'amount' => $amount];
        }
        $totals = $constituents->map(function ($constituent) use ($grams, $values, $dataset) {
            $forFood = $values[$constituent->id] ?? [];
            $total = '0';
            $known = 0;
            foreach ($grams as $entry) {
                $value = $forFood[$entry['id']] ?? null;
                if ($value?->status === 'quantified' && $value->amount_scaled !== null) {
                    $contribution = bcdiv(
                        bcmul(self::amount($value->amount_scaled), $entry['amount'], CiqualXml::SCALE + 3),
                        (string) $dataset->basis_grams,
                        self::RESULT_SCALE
                    );
                    $total = bcadd($total, $contribution, self::RESULT_SCALE);
                    $known++;
                }
            }
            $count = count($grams);

            return (array) $constituent + [
                'known_total' => $known > 0 ? self::trimDecimal($total) : null,
                'quantified_count' => $known,
                'ingredient_count' => $count,
                'missing_food_count' => $count - $known,
                'completeness' => $known === 0 ? 'not_available' : ($known === $count ? 'complete' : 'partial'),
            ];
        });

        return [
            'dataset_id' => $dataset->id,
            'version' => $dataset->version,
            'checksum' => $dataset->source_checksum,
            'basis_grams' => $dataset->basis_grams,
            'totals' => $totals->all(),
        ];
    }

    public static function validGrams(string $grams): bool
    {
        return (bool) preg_match(self::GRAMS_PATTERN, $grams) && (bool) preg_match('/[1-9]/', $grams);
    }

    public static function amount(int|string $integer): string
    {
        return self::trimDecimal(bcdiv((string) $integer, '1000000000', CiqualXml::SCALE));
    }

    public static function trimDecimal(string $value): string
    {
        return str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
    }
}
