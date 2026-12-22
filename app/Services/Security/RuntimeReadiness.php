<?php

namespace App\Services\Security;

use App\Services\Access\AccountMail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RuntimeReadiness
{
    /** Private CLI only. Probe keys expire and are removed; no clinical reads or writes. */
    public function checks(bool $production, bool $release = false): array
    {
        $checks = [];
        $checks['environment'] = $production ? app()->environment('production') : app()->environment('local', 'testing');
        $checks['runtime_configuration'] = ! app(DistributedRuntime::class)->issues();
        $checks['database'] = $this->probe(fn () => DB::select('SELECT 1'));
        $checks['cache'] = $this->cache(config('cache.default'));
        $checks['limiter'] = $this->cache(config('cache.limiter') ?: config('cache.default'));
        $checks['session_backend'] = $this->probe(function () {
            $session = app('session')->driver();
            $id = Str::random(40);
            $handler = $session->getHandler();
            // Only an unused random identity is touched, never a user's session.
            try {
                if (! $handler->write($id, '{}') || $handler->read($id) !== '{}') {
                    throw new \RuntimeException;
                }
            } finally {
                $handler->destroy($id);
            }
        });
        if (config('runtime.scheduler_enabled')) {
            $checks['scheduler_heartbeat'] = $this->probe(function () {
                $last = Cache::get('operations:scheduler:last_seen');
                if (! is_numeric($last) || $last < now()->subMinutes(3)->timestamp || $last > now()->timestamp) {
                    throw new \RuntimeException;
                }
            });
        }
        if (config('runtime.queue_enabled')) {
            $checks['queue_backend'] = $this->probe(fn () => app('queue')->connection()->size());
            $checks['failed_job_storage'] = $this->probe(fn () => DB::connection(config('queue.failed.database'))->table(config('queue.failed.table'))->count());
        }
        if ($production) {
            $checks['production_safety'] = ! app(ProductionSafety::class)->issues();
            $checks['production_declarations'] = ! app(ProductionReadiness::class)->issues();
            $checks['account_mail'] = ! app(AccountMail::class)->issues();
            $checks['no_development_identities'] = ! app(ProductionSafety::class)->hasDevelopmentIdentities();
            $checks['application_key'] = (bool) config('app.key');
        }
        if ($release) {
            $checks['migrations_current'] = $this->probe(function () {
                $migrator = app('migrator');
                if (! $migrator->repositoryExists()) {
                    throw new \RuntimeException;
                }
                $files = $migrator->getMigrationFiles(database_path('migrations'));
                if (array_diff(array_keys($files), $migrator->getRepository()->getRan())) {
                    throw new \RuntimeException;
                }
            });
            if ($production) {
                $checks['release_caches'] = app()->configurationIsCached() && app()->routesAreCached()
                    && is_file(app()->getCachedEventsPath()) && is_dir(config('view.compiled'));
            }
        }

        return $checks;
    }

    private function probe(callable $operation): bool
    {
        try {
            $operation();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function cache(?string $store): bool
    {
        return $this->probe(function () use ($store) {
            $cache = Cache::store($store);
            $key = 'operations:probe:'.Str::uuid();
            try {
                if (! $cache->add($key, 1, 30) || $cache->increment($key) !== 2 || (int) $cache->get($key) !== 2) {
                    throw new \RuntimeException;
                }
            } finally {
                $cache->forget($key);
            }
        });
    }
}
