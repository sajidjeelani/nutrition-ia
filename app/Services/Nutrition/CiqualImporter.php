<?php

namespace App\Services\Nutrition;

use Generator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CiqualImporter
{
    private const GROUP_LEVELS = ['alim_grp', 'alim_ssgrp', 'alim_ssssgrp'];

    public function __construct(private readonly CiqualXml $xml) {}

    public function run(string $directory, bool $dryRun = false, bool $activate = false): array
    {
        $directory = realpath($directory);
        if ($directory === false || ! is_dir($directory)) {
            throw new InvalidArgumentException('Provide a local directory containing the official extracted XML bundle.');
        }
        $releases = config('ciqual.releases');
        $matches = array_filter($releases, fn ($release) => is_file($directory.'/alim_'.$release['suffix'].'.xml'));
        if (count($matches) !== 1 || ($dryRun && $activate)) {
            throw new InvalidArgumentException('Supply exactly one supported release. Dry run and activation are separate operations.');
        }
        $version = (string) array_key_first($matches);
        $release = reset($matches);
        [$files, $hashes] = $this->manifest($directory, $release);
        $checksum = hash('sha256', json_encode($hashes, JSON_THROW_ON_ERROR));

        $groups = $this->groups($files['alim_grp']);
        $foods = $this->uniqueRows($files['alim'], 'alim_code', function ($row) use (&$groups) {
            $path = $this->groupPath($row);
            // Ciqual uses an all-zero path for an unclassified food and omits it from alim_grp.
            if ($path === '00/0000/000000' && ! isset($groups[$path])) {
                $groups[$path] = [
                    'source_code' => '00', 'parent_path' => null, 'depth' => 1,
                    'name_fr' => 'Non classé', 'name_en' => 'Unclassified',
                ];
            }
            if (! isset($groups[$path])) {
                throw new InvalidArgumentException('Food refers to an unknown group path.');
            }
            $fr = $this->xml->field($row, 'alim_nom_fr', 500, true);
            $en = $this->xml->field($row, 'alim_nom_eng', 500);

            return [
                'group_path' => $path, 'name_fr' => $fr, 'name_en' => $en,
                'scientific_name' => $this->xml->field($row, 'alim_nom_sci', 500),
                'jones_factor' => $this->xml->field($row, 'facteur_jones', 32),
                'search_fr' => CiqualXml::normalize($fr), 'search_en' => $en ? CiqualXml::normalize($en) : null,
            ];
        });
        $constituents = $this->uniqueRows($files['const'], 'const_code', fn ($row) => $this->xml->constituent($row, $release['basis_grams']));
        $sources = $this->uniqueRows($files['sources'], 'source_code', function ($row) {
            if (! array_key_exists('ref_citation', $row)) {
                throw new InvalidArgumentException('Missing XML field: ref_citation.');
            }

            // Some official source codes carry an explicitly empty citation.
            return ['citation' => $this->xml->field($row, 'ref_citation', 8000) ?? ''];
        });
        if (count($foods) !== $release['food_count'] || count($constituents) !== $release['constituent_count']) {
            throw new InvalidArgumentException('Food or constituent counts differ from the release manifest.');
        }
        $report = ['version' => $version, 'checksum' => $checksum, 'foods' => count($foods), 'constituents' => count($constituents)];

        if ($dryRun) {
            $report['values'] = iterator_count($this->values($files['compo'], $foods, $constituents, $sources));
            $this->assertUnchanged($directory, $release, $hashes);

            return $report + ['result' => 'validated; no database writes'];
        }

        return DB::transaction(function () use ($directory, $release, $hashes, $version, $checksum, $report, $files, $groups, $foods, $constituents, $sources, $activate) {
            $datasets = DB::table('nutrition_datasets')->where('source', 'ciqual');
            $existing = (clone $datasets)->where('version', $version)->lockForUpdate()->first();
            if ($existing && ! hash_equals($existing->source_checksum, $checksum)) {
                throw new InvalidArgumentException('This version already exists with a different checksum. Review required.');
            }

            $id = $existing?->id ?? DB::table('nutrition_datasets')->insertGetId([
                'source' => 'ciqual', 'name' => 'Ciqual French food composition table', 'version' => $version,
                'published_at' => $release['published_at'], 'imported_at' => now(), 'source_url' => $release['source_url'],
                'source_checksum' => $checksum, 'attribution' => $release['attribution'],
                'food_count' => count($foods), 'constituent_count' => count($constituents), 'value_count' => 0,
                'basis_grams' => $release['basis_grams'], 'file_checksums' => json_encode($hashes, JSON_THROW_ON_ERROR),
            ]);
            $count = $existing?->value_count ?? $this->persist($id, $files['compo'], $groups, $foods, $constituents, $sources);
            if (! $existing) {
                DB::table('nutrition_datasets')->where('id', $id)->update(['value_count' => $count]);
            }
            $this->assertUnchanged($directory, $release, $hashes);
            if ($activate && $existing?->active_source !== 'ciqual') {
                (clone $datasets)->where('active_source', 'ciqual')->update(['active_source' => null]);
                (clone $datasets)->where('id', $id)->update(['active_source' => 'ciqual']);
            }

            return $report + [
                'values' => $count, 'result' => $existing ? 'already imported' : 'imported',
                'active' => $activate || $existing?->active_source === 'ciqual',
            ];
        });
    }

    private function manifest(string $directory, array $release): array
    {
        $files = $hashes = [];
        foreach (['alim', 'alim_grp', 'compo', 'const', 'sources'] as $kind) {
            $filename = $kind.'_'.$release['suffix'].'.xml';
            $file = $directory.'/'.$filename;
            if (! is_file($file) || ! is_readable($file) || filesize($file) > 100 * 1024 * 1024) {
                throw new InvalidArgumentException("Missing, unreadable or oversized release file: $filename.");
            }
            if (! hash_equals($release['md5'][$kind], (string) hash_file('md5', $file))) {
                throw new InvalidArgumentException("Official manifest checksum mismatch: $filename.");
            }
            $hash = hash_file('sha256', $file);
            if ($hash === false) {
                throw new InvalidArgumentException("Unable to hash release file: $filename.");
            }
            $files[$kind] = $file;
            $hashes[$filename] = $hash;
        }

        return [$files, $hashes];
    }

    private function assertUnchanged(string $directory, array $release, array $hashes): void
    {
        if ($this->manifest($directory, $release)[1] !== $hashes) {
            throw new InvalidArgumentException('Release files changed during import.');
        }
    }

    private function groupPath(array $row): string
    {
        $codes = [];
        foreach (self::GROUP_LEVELS as $depth => $key) {
            $code = $this->xml->code($row, $key.'_code', $depth === 0);
            if ($code !== null) {
                if (count($codes) !== $depth) {
                    throw new InvalidArgumentException('Food group path skips a hierarchy level.');
                }
                $codes[] = $code;
            }
        }

        return implode('/', $codes);
    }

    private function groups(string $file): array
    {
        $groups = [];
        foreach ($this->xml->rows($file) as $row) {
            $parent = null;
            foreach (explode('/', $this->groupPath($row)) as $depth => $code) {
                $path = $parent === null ? $code : $parent.'/'.$code;
                $level = self::GROUP_LEVELS[$depth];
                $group = [
                    'source_code' => $code, 'parent_path' => $parent, 'depth' => $depth + 1,
                    'name_fr' => $this->xml->field($row, $level.'_nom_fr', 255, true),
                    'name_en' => $this->xml->field($row, $level.'_nom_eng', 255),
                ];
                if (isset($groups[$path]) && $groups[$path] !== $group) {
                    throw new InvalidArgumentException('Conflicting names for a food group path.');
                }
                $groups[$path] = $group;
                $parent = $path;
            }
        }

        return $groups;
    }

    private function uniqueRows(string $file, string $field, callable $normalize): array
    {
        $result = [];
        foreach ($this->xml->rows($file) as $row) {
            $code = $this->xml->code($row, $field);
            if (isset($result[$code])) {
                throw new InvalidArgumentException("Duplicate identity in $field.");
            }
            $result[$code] = $normalize($row);
        }

        return $result;
    }

    private function values(string $file, array $foods, array $constituents, array $sources): Generator
    {
        $foodOrdinals = array_flip(array_keys($foods));
        $constituentOrdinals = array_flip(array_keys($constituents));
        $seen = [];
        foreach ($this->xml->rows($file) as $line => $row) {
            try {
                $food = $this->xml->code($row, 'alim_code');
                $constituent = $this->xml->code($row, 'const_code');
                if (! isset($foodOrdinals[$food], $constituentOrdinals[$constituent])) {
                    throw new InvalidArgumentException('Unknown food or constituent.');
                }
                $index = $foodOrdinals[$food] * count($constituents) + $constituentOrdinals[$constituent];
                if (isset($seen[$index])) {
                    throw new InvalidArgumentException('Duplicate food/constituent pair.');
                }
                $seen[$index] = true;
                $value = $this->xml->composition($row);
                if ($value['source_code'] !== null && ! isset($sources[$value['source_code']])) {
                    throw new InvalidArgumentException('Unknown composition source code.');
                }
            } catch (InvalidArgumentException $e) {
                throw new InvalidArgumentException("Composition row $line: ".$e->getMessage(), previous: $e);
            }
            yield [$food, $constituent, $value];
        }
    }

    private function bulk(string $table, int $dataset, array $rows): array
    {
        foreach (array_chunk($rows, 75, true) as $batch) {
            $entries = [];
            foreach ($batch as $code => $row) {
                $entries[] = ['dataset_id' => $dataset, 'source_code' => (string) $code] + $row;
            }
            DB::table($table)->insert($entries);
        }

        return $table === 'nutrition_sources' ? [] : DB::table($table)->where('dataset_id', $dataset)->pluck('id', 'source_code')->all();
    }

    private function persist(int $dataset, string $file, array $groups, array $foods, array $constituents, array $sources): int
    {
        $groupIds = [];
        foreach ($groups as $path => $group) {
            $group['parent_id'] = $group['parent_path'] === null ? null : $groupIds[$group['parent_path']];
            unset($group['parent_path']);
            $groupIds[$path] = DB::table('nutrition_food_groups')->insertGetId(['dataset_id' => $dataset, 'source_path' => (string) $path] + $group);
        }
        foreach ($foods as &$food) {
            $food['food_group_id'] = $groupIds[$food['group_path']];
            unset($food['group_path']);
        }
        unset($food);
        $foodIds = $this->bulk('nutrition_foods', $dataset, $foods);
        $constituentIds = $this->bulk('nutrition_constituents', $dataset, $constituents);
        $this->bulk('nutrition_sources', $dataset, $sources);

        $batch = [];
        $count = 0;
        foreach ($this->values($file, $foods, $constituents, $sources) as [$food, $constituent, $value]) {
            $batch[] = ['dataset_id' => $dataset, 'food_id' => $foodIds[$food], 'constituent_id' => $constituentIds[$constituent]] + $value;
            $count++;
            if (count($batch) === 80) {
                DB::table('nutrition_food_values')->insert($batch);
                $batch = [];
            }
        }
        if ($batch !== []) {
            DB::table('nutrition_food_values')->insert($batch);
        }

        return $count;
    }
}
