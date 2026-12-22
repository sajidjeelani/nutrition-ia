<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class CheckCiqual extends Command
{
    protected $signature = 'nutrition:ciqual-check';

    protected $description = 'Check local Ciqual version and reference data integrity';

    public function handle(): int
    {
        if (! Schema::hasTable('nutrition_datasets')) {
            $this->error('Nutrition migrations are pending.');

            return self::FAILURE;
        }
        $datasets = DB::table('nutrition_datasets')->where('source', 'ciqual')->orderBy('id')->cursor();
        $active = 0;
        $valid = true;
        foreach ($datasets as $dataset) {
            $on = $dataset->active_source === 'ciqual';
            $active += (int) $on;
            $foodCount = $this->countRows('foods', $dataset->id);
            $constituentCount = $this->countRows('constituents', $dataset->id);
            $valueCount = $this->countRows('food_values', $dataset->id);
            $orphanCount = $this->orphans('foods', 'food_groups', 'food_group_id', $dataset->id)
                + $this->orphans('food_groups', 'food_groups', 'parent_id', $dataset->id)
                + $this->orphans('food_values', 'foods', 'food_id', $dataset->id)
                + $this->orphans('food_values', 'constituents', 'constituent_id', $dataset->id)
                + $this->orphans('food_values', 'sources', 'source_code', $dataset->id, 'source_code');
            $hashes = json_decode($dataset->file_checksums, true);
            if (is_array($hashes)) {
                ksort($hashes);
            }
            $checksum = is_array($hashes) && hash_equals($dataset->source_checksum, hash('sha256', json_encode($hashes, JSON_THROW_ON_ERROR)));
            $valid = $valid && $checksum && $orphanCount === 0
                && $foodCount === (int) $dataset->food_count && $constituentCount === (int) $dataset->constituent_count
                && $valueCount === (int) $dataset->value_count;
            $this->line("Ciqual {$dataset->version}: $foodCount foods, $constituentCount constituents, $valueCount values, $orphanCount broken references.");
            $this->line('Active: '.($on ? 'yes' : 'no').'; stored manifest checksum: '.($checksum ? 'valid' : 'invalid').'; duplicate identities: prevented by unique keys.');
        }
        if ($active !== 1) {
            $this->warn('No active Ciqual dataset. Import and activate a reviewed release.');
        }

        return $valid && $active === 1 ? self::SUCCESS : self::FAILURE;
    }

    private function countRows(string $table, int $dataset): int
    {
        return DB::table('nutrition_'.$table)->where('dataset_id', $dataset)->count();
    }

    private function orphans(string $child, string $parent, string $key, int $dataset, string $parentKey = 'id'): int
    {
        return DB::table("nutrition_$child as child")->where('child.dataset_id', $dataset)
            ->whereNotNull("child.$key")
            ->leftJoin("nutrition_$parent as parent", function ($join) use ($key, $parentKey) {
                $join->on('child.dataset_id', '=', 'parent.dataset_id')->on("child.$key", '=', "parent.$parentKey");
            })
            ->whereNull("parent.$parentKey")->count();
    }
}
