<?php

namespace App\Console\Commands;

use App\Services\Operations\RecoveryFixture;
use App\Services\Operations\RecoveryRehearsal;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

final class RecoveryRehearse extends Command
{
    protected $signature = 'seve:recovery-rehearse {--source= : New disposable seve_qa_recovery_* database} {--target= : Different new disposable database} {--mysql-bin= : Local MySQL client binary directory} {--dry-run : Plan only (default)} {--execute : Run isolated rehearsal} {--cleanup : Remove only databases/files created by this execution after success}';

    protected $description = 'Guarded local synthetic MySQL backup/restore rehearsal; never operates on the primary database';

    public function handle(RecoveryRehearsal $recovery, RecoveryFixture $fixture): int
    {
        $owned = [];
        $directory = null;
        $admin = null;
        $original = config('database.default');
        $originalSchema = Schema::getFacadeRoot();
        $stage = 'guards';
        try {
            $primary = DB::connection()->getConfig();
            $source = (string) $this->option('source');
            $target = (string) $this->option('target');
            RecoveryRehearsal::validateNames($source, $target, $primary['database'] ?? null);
            if (! app()->environment('local') || ($primary['driver'] ?? '') !== 'mysql' || ! in_array($primary['host'] ?? '', ['localhost', '127.0.0.1', '::1'], true)) {
                throw new \RuntimeException('Local loopback MySQL only.');
            }
            $this->line('Plan: create two new guarded QA databases; migrate/seed source; private SQL backup/checksum; drop only owned source; restore target; compare all rows/FKs.');
            if ($this->option('dry-run') || ! $this->option('execute')) {
                return self::SUCCESS;
            }
            $bin = realpath((string) $this->option('mysql-bin'));
            $suffix = PHP_OS_FAMILY === 'Windows' ? '.exe' : '';
            if (! $bin || ! is_file($bin.'/mysql'.$suffix) || ! is_file($bin.'/mysqldump'.$suffix)) {
                throw new \RuntimeException('Explicit MySQL client directory required.');
            }
            config(['database.connections.recovery_admin' => array_replace($primary, ['database' => null, 'url' => null])]);
            $admin = DB::connection('recovery_admin');
            // Check BOTH names before creating either. Never adopt an existing database.
            foreach ([$source, $target] as $name) {
                if ($admin->selectOne('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?', [$name])) {
                    throw new \RuntimeException('QA database already exists; refusing to adopt it.');
                }
            }
            $directory = storage_path('app/private/recovery-qa/'.Str::uuid());
            if (! mkdir($directory, 0700, true)) {
                throw new \RuntimeException('Private QA directory unavailable.');
            }
            $credentials = $directory.'/client.cnf';
            $quote = fn ($value) => '"'.str_replace(['\\', '"', "\r", "\n"], ['\\\\', '\\"', '\\r', '\\n'], (string) $value).'"';
            file_put_contents($credentials, "[client]\nhost=".$quote($primary['host'])."\nport=".(int) $primary['port']."\nuser=".$quote($primary['username'])."\npassword=".$quote($primary['password'])."\n");
            chmod($credentials, 0600);
            foreach ([$source, $target] as $name) {
                $admin->statement('CREATE DATABASE `'.$name.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                $owned[] = $name;
            }
            foreach (['recovery_source' => $source, 'recovery_target' => $target] as $connection => $database) {
                config(['database.connections.'.$connection => array_replace($primary, ['database' => $database, 'url' => null])]);
            }
            // Migration classes use the selected connection; no primary-schema DDL is issued.
            DB::setDefaultConnection('recovery_source');
            // Schema may already have been resolved during provider boot. Bind explicitly.
            Schema::swap(DB::connection('recovery_source')->getSchemaBuilder());
            $stage = 'qa_migrations';
            $migration = Artisan::call('migrate', ['--database' => 'recovery_source', '--force' => true]);
            if ($migration !== 0) {
                throw new \RuntimeException('Isolated migrations failed.');
            }
            $stage = 'synthetic_fixture';
            $fixture->seed(DB::connection('recovery_source'));
            $before = $recovery->inventory(DB::connection('recovery_source'));
            $fkBefore = $recovery->foreignKeys(DB::connection('recovery_source'));
            $dump = $directory.'/synthetic.sql';
            $stage = 'export';
            $export = new Process([$bin.'/mysqldump'.$suffix, '--defaults-extra-file='.$credentials, '--single-transaction', '--skip-comments', '--no-tablespaces', '--hex-blob', '--set-gtid-purged=OFF', '--result-file='.$dump, $source]);
            $export->setTimeout(120)->run();
            if (! $export->isSuccessful() || ! is_file($dump) || filesize($dump) === 0) {
                throw new \RuntimeException('Private SQL export failed.');
            }
            chmod($dump, 0600);
            $checksum = hash_file('sha256', $dump);
            DB::disconnect('recovery_source');
            $started = microtime(true);
            $stage = 'restore';
            $admin->statement('DROP DATABASE `'.$source.'`');
            $owned = array_values(array_diff($owned, [$source]));
            $input = fopen($dump, 'rb');
            try {
                $restore = new Process([$bin.'/mysql'.$suffix, '--defaults-extra-file='.$credentials, '--database='.$target]);
                $restore->setInput($input)->setTimeout(120)->run();
            } finally {
                fclose($input);
            }
            if (! $restore->isSuccessful() || ! hash_equals($checksum, hash_file('sha256', $dump))) {
                throw new \RuntimeException('Private SQL restore/checksum failed.');
            }
            $after = $recovery->inventory(DB::connection('recovery_target'));
            $stage = 'integrity';
            $fkAfter = $recovery->foreignKeys(DB::connection('recovery_target'));
            if ($before !== $after || $fkBefore !== $fkAfter) {
                throw new \RuntimeException('Restored inventory differs.');
            }
            $report = ['at' => now()->toIso8601String(), 'result' => 'PASS', 'sha256' => $checksum, 'tables' => count($after), 'rows' => array_sum(array_column($after, 'count')), 'foreign_keys' => $fkAfter, 'recovery_seconds' => round(microtime(true) - $started, 3), 'inventory' => $after];
            file_put_contents($directory.'/manifest.json', json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            $this->line('Rehearsal PASS: '.$report['tables'].' tables; '.$report['rows'].' rows; '.$fkAfter.' foreign keys; recovery '.$report['recovery_seconds'].' seconds.');
            $this->line('SQL SHA-256: '.$checksum);
            if ($this->option('cleanup')) {
                DB::disconnect('recovery_target');
                foreach ($owned as $name) {
                    $admin->statement('DROP DATABASE `'.$name.'`');
                }
                $owned = [];
                unlink($dump);
                $this->line('Owned disposable databases and SQL dump removed; private manifest retained.');
            } else {
                $this->line('QA target and private dump retained; follow the documented explicit cleanup procedure.');
            }

            return self::SUCCESS;
        } catch (\InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::INVALID;
        } catch (\Throwable) {
            $this->error('Rehearsal failed at '.$stage.'. Inspect private QA artifacts and owned databases using the runbook. No exception or credential output.');

            return self::FAILURE;
        } finally {
            DB::setDefaultConnection($original);
            Schema::swap($originalSchema);
            // Credentials are never retained, including after a failed rehearsal.
            if ($directory && is_file($directory.'/client.cnf')) {
                unlink($directory.'/client.cnf');
            }
            if ($directory) {
                file_put_contents($directory.'/owned-databases.json', json_encode($owned));
            }
        }
    }
}
