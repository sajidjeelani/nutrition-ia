<?php

namespace App\Services\Operations;

use Illuminate\Database\Connection;

final class RecoveryRehearsal
{
    public static function validateNames(string $source, string $target, ?string $primary): void
    {
        foreach ([$source, $target] as $name) {
            self::validateName($name, $primary);
        }
        if ($source === $target) {
            throw new \InvalidArgumentException('Source and target must differ.');
        }
    }

    public static function validateName(string $name, ?string $primary): void
    {
        if (! preg_match('/\Aseve_qa_recovery_[a-z0-9_]{1,40}\z/D', $name) || strcasecmp($name, (string) $primary) === 0) {
            throw new \InvalidArgumentException('Disposable QA names required; primary database forbidden.');
        }
    }

    /** Scope inventory to this database, never all server schemas. No row values leave this method. */
    public function inventory(Connection $db): array
    {
        $result = [];
        foreach ($db->select('SELECT TABLE_NAME AS name FROM information_schema.TABLES WHERE TABLE_SCHEMA=? ORDER BY TABLE_NAME', [$db->getDatabaseName()]) as $entry) {
            $hash = hash_init('sha256');
            $query = $db->table($entry->name);
            foreach ($db->getSchemaBuilder()->getColumnListing($entry->name) as $column) {
                $query->orderBy($column);
            }
            $count = 0;
            foreach ($query->cursor() as $row) {
                hash_update($hash, json_encode($row, JSON_THROW_ON_ERROR));
                $count++;
            }
            $result[$entry->name] = ['count' => $count, 'sha256' => hash_final($hash)];
        }

        return $result;
    }

    /** Validate all composite FKs, including rows imported while dump FK checks were off. */
    public function foreignKeys(Connection $db): int
    {
        $keys = collect($db->select('SELECT TABLE_NAME AS child_table, CONSTRAINT_NAME AS constraint_name, COLUMN_NAME AS child_column, REFERENCED_TABLE_NAME AS parent_table, REFERENCED_COLUMN_NAME AS parent_column FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=? AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION', [$db->getDatabaseName()]))->groupBy(fn ($r) => $r->child_table.'.'.$r->constraint_name);
        $wrap = fn ($name) => $db->getQueryGrammar()->wrap($name);
        foreach ($keys as $columns) {
            $first = $columns->first();
            $notNull = $columns->map(fn ($c) => $wrap('c.'.$c->child_column).' IS NOT NULL')->implode(' AND ');
            $join = $columns->map(fn ($c) => $wrap('p.'.$c->parent_column).'='.$wrap('c.'.$c->child_column))->implode(' AND ');
            $query = 'SELECT COUNT(*) AS failures FROM '.$wrap($first->child_table).' AS c WHERE '.$notNull.' AND NOT EXISTS (SELECT 1 FROM '.$wrap($first->parent_table).' AS p WHERE '.$join.')';
            if ((int) $db->selectOne($query)->failures !== 0) {
                throw new \RuntimeException('Restored relationship validation failed.');
            }
        }

        return $keys->count();
    }
}
