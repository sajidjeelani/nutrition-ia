<?php

namespace App\Http\Controllers\Clinical;

use App\Http\Controllers\Controller;
use App\Services\Nutrition\NutritionCalculator;
use App\Services\Nutrition\NutritionCatalog;
use Illuminate\Http\Request;

final class NutritionCalculatorController extends Controller
{
    public function index(Request $request, NutritionCatalog $catalog, NutritionCalculator $calculator)
    {
        $dataset = $catalog->active();
        $input = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'dataset' => ['required_if:action,calculate', 'nullable', 'integer', 'min:1'],
            'action' => ['nullable', 'in:search,calculate'],
            'pick' => ['nullable', 'regex:/\A[0-9]{1,16}\z/'],
            'remove' => ['nullable', 'regex:/\A[0-9]{1,16}\z/'],
            'items' => ['nullable', 'array', 'list', 'max:'.NutritionCalculator::MAX_INGREDIENTS],
            'items.*' => ['array:food,grams'],
            'items.*.food' => ['required', 'distinct', 'regex:/\A[0-9]{1,16}\z/'],
            'items.*.grams' => ['nullable', 'string', 'max:10'],
        ]);
        $query = trim($input['q'] ?? '');
        $items = $input['items'] ?? [];
        $results = collect();
        $foods = collect();
        $totals = null;
        $message = null;
        if ($dataset) {
            if ($request->isMethod('post') && (int) ($input['dataset'] ?? 0) !== (int) $dataset->id) {
                $message = __('ciqual.changed');
                $items = [];
            } elseif (isset($input['pick'])) {
                $pick = $input['pick'];
                if (count($items) === NutritionCalculator::MAX_INGREDIENTS && ! in_array($pick, array_column($items, 'food'), true)) {
                    $message = __('ciqual.limit', ['count' => NutritionCalculator::MAX_INGREDIENTS]);
                } elseif (! in_array($pick, array_column($items, 'food'), true)) {
                    $items[] = ['food' => $pick, 'grams' => null];
                }
            } elseif (isset($input['remove'])) {
                $items = array_values(array_filter($items, fn ($item) => $item['food'] !== $input['remove']));
            }
            if ($items !== []) {
                $foods = $catalog->selectedFoods($dataset->id, array_column($items, 'food'));
                if ($foods->count() !== count($items)) {
                    $message = __('ciqual.invalid_food');
                    $items = array_values(array_filter($items, fn ($item) => isset($foods[$item['food']])));
                }
            }
            if (! $message && ($input['action'] ?? null) === 'calculate') {
                if ($items !== [] && collect($items)->every(fn ($item) => NutritionCalculator::validGrams($item['grams'] ?? ''))) {
                    $totals = $calculator->calculate($dataset->id, $items)['totals'];
                } else {
                    $message = __('ciqual.invalid_grams');
                }
            }
            $results = $catalog->search($dataset->id, $query);
        }

        return view('nutrition.calculator', compact('dataset', 'query', 'items', 'foods', 'results', 'totals', 'message', 'catalog'));
    }

    public function show(string $locale, string $version, string $food, NutritionCatalog $catalog)
    {
        $dataset = $catalog->version($version);
        abort_unless($dataset, 404);
        $entry = $catalog->selectedFoods($dataset->id, [$food])->get($food);
        abort_unless($entry, 404);
        $values = $catalog->composition($dataset->id, $entry->id);

        return view('nutrition.food', compact('dataset', 'entry', 'values', 'catalog'));
    }
}
