<?php

namespace App\Services\Nutrition;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class NutritionCatalog
{
    public function active(): ?object
    {
        return DB::table('nutrition_datasets')->where('active_source', 'ciqual')->first();
    }

    public function version(string $version): ?object
    {
        return DB::table('nutrition_datasets')->where('source', 'ciqual')->where('version', $version)->first();
    }

    public function search(int $dataset, string $term): Collection
    {
        $query = CiqualXml::normalize($term);
        if ($query === '') {
            return collect();
        }

        $foods = $this->foods($dataset);
        foreach (preg_split('/ +/', $query, -1, PREG_SPLIT_NO_EMPTY) as $token) {
            $foods->where(function ($matches) use ($token) {
                $matches->where('f.search_fr', 'like', $token.'%')->orWhere('f.search_fr', 'like', '% '.$token.'%')
                    ->orWhere('f.search_en', 'like', $token.'%')->orWhere('f.search_en', 'like', '% '.$token.'%')
                    ->orWhere('f.source_code', $token);
            });
        }

        return $foods->orderByRaw(
            'CASE WHEN f.search_fr = ? THEN 0 WHEN f.source_code = ? THEN 1 WHEN f.search_fr LIKE ? THEN 2 WHEN f.search_en = ? THEN 3 WHEN f.search_en LIKE ? THEN 4 ELSE 5 END',
            [$query, $query, $query.'%', $query, $query.'%']
        )->orderBy('f.search_fr')->orderBy('f.source_code')->limit(25)->get();
    }

    public function selectedFoods(int $dataset, array $codes): Collection
    {
        return $this->foods($dataset)->whereIn('f.source_code', $codes)->get()->keyBy('source_code');
    }

    public function references(array $ids): Collection
    {
        if ($ids === []) {
            return collect();
        }

        return $this->foods()->join('nutrition_datasets as d', 'd.id', '=', 'f.dataset_id')
            ->where('d.source', 'ciqual')->whereIn('f.id', $ids)
            ->addSelect('f.dataset_id', 'd.active_source', 'd.name as dataset_name', 'd.version', 'd.attribution', 'd.source_checksum', 'd.basis_grams')
            ->get()->keyBy('id');
    }

    public function composition(int $dataset, int $food): Collection
    {
        return DB::table('nutrition_constituents as c')->where('c.dataset_id', $dataset)
            ->leftJoin('nutrition_food_values as v', function ($join) use ($food) {
                $join->on('c.id', '=', 'v.constituent_id')->on('c.dataset_id', '=', 'v.dataset_id')->where('v.food_id', $food);
            })
            ->select('c.*', 'v.status', 'v.amount_scaled', 'v.upper_bound_scaled', 'v.raw_value', 'v.source_confidence')
            ->orderByDesc('c.key_nutrient')->orderBy('c.source_code')->get();
    }

    public function label(object $row, string $prefix = 'name'): string
    {
        return app()->getLocale() === 'en' && $row->{$prefix.'_en'} ? $row->{$prefix.'_en'} : $row->{$prefix.'_fr'};
    }

    private function foods(?int $dataset = null)
    {
        return DB::table('nutrition_foods as f')->when($dataset !== null, fn ($query) => $query->where('f.dataset_id', $dataset))
            ->join('nutrition_food_groups as g', 'f.food_group_id', '=', 'g.id')
            ->select('f.id', 'f.source_code', 'f.name_fr', 'f.name_en', 'g.name_fr as group_fr', 'g.name_en as group_en');
    }
}
