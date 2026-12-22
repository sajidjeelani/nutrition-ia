<?php

namespace Tests\Feature;

use App\Mail\AccountMessage;
use App\Services\Operations\RecoveryRehearsal;
use App\Services\Security\DistributedRuntime;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\CacheManager;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class DistributedRuntimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_multi_instance_refuses_local_and_failover_stores(): void
    {
        config(['runtime.multi_instance' => true]);
        foreach (['file', 'array', 'cookie', 'database', 'failover'] as $driver) {
            config(['session.driver' => $driver, 'cache.default' => $driver, 'cache.limiter' => $driver]);
            $issues = app(DistributedRuntime::class)->issues();
            $this->assertContains('shared_redis_sessions_required', $issues);
            $this->assertContains('shared_redis_cache_required', $issues);
            $this->assertContains('shared_redis_limiter_required', $issues);
        }
    }

    public function test_reviewed_shared_configuration_is_accepted_without_connecting(): void
    {
        config(['runtime.multi_instance' => true, 'session.driver' => 'redis', 'session.encrypt' => true, 'session.connection' => 'default', 'cache.default' => 'redis', 'cache.limiter' => 'redis', 'runtime.queue_enabled' => true, 'queue.default' => 'redis']);
        foreach (['default', 'cache'] as $connection) {
            config(["database.redis.$connection.scheme" => 'tls', "database.redis.$connection.password" => 'fictional-contract-only', "database.redis.$connection.url" => null]);
        }
        $this->assertSame([], app(DistributedRuntime::class)->issues());
        config(['database.redis.cache.scheme' => 'tcp']);
        $this->assertContains('redis_tls_required', app(DistributedRuntime::class)->issues());
        config(['queue.connections.redis.retry_after' => 60]);
        $this->assertContains('queue_timeout_must_precede_retry', app(DistributedRuntime::class)->issues());
        config(['session.store' => 'failover']);
        $this->assertContains('shared_redis_session_store_required', app(DistributedRuntime::class)->issues());
    }

    public function test_local_defaults_and_explicit_preflight_modes(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertFalse(config('runtime.multi_instance'));
        $this->assertSame([], app(DistributedRuntime::class)->issues());
        $this->artisan('seve:release-check')->assertExitCode(2);
        $this->artisan('seve:release-check --local')->assertSuccessful();
        $this->artisan('seve:release-check --production-readiness')->assertFailed();
        $this->artisan('seve:release-check --local --production-readiness')->assertExitCode(2);
    }

    public function test_independent_limiter_contexts_share_one_database_budget(): void
    {
        Schema::create('runtime_cache', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->mediumText('value');
            $t->integer('expiration');
        });
        config(['cache.stores.shared' => ['driver' => 'database', 'table' => 'runtime_cache', 'connection' => 'sqlite'], 'cache.limiter' => 'shared']);
        // Independent manager/repository objects simulate two nodes; same isolated SQL backend.
        $a = new RateLimiter((new CacheManager($this->app))->store('shared'));
        $b = new RateLimiter((new CacheManager($this->app))->store('shared'));
        $this->assertSame(1, $a->hit('login:fictional-shared-key', 60));
        $this->assertSame(2, $b->hit('login:fictional-shared-key', 60));
        $this->assertTrue($a->tooManyAttempts('login:fictional-shared-key', 2));
        $this->assertTrue($b->tooManyAttempts('login:fictional-shared-key', 2));
        $this->app->forgetInstance(RateLimiter::class);
        $bound = $this->app->make(RateLimiter::class);
        $this->assertSame(2, $bound->attempts('login:fictional-shared-key'));
    }

    public function test_security_cache_failure_does_not_become_an_unlimited_budget(): void
    {
        $store = \Mockery::mock(Repository::class);
        $store->shouldReceive('getStore')->andReturn(new ArrayStore);
        $store->shouldReceive('get')->andThrow(new \RuntimeException('isolated failure'));
        $limiter = new RateLimiter($store);
        $this->expectException(\RuntimeException::class);
        $limiter->tooManyAttempts('login:failure', 5);
    }

    public function test_scheduler_is_opt_in_and_uses_native_coordination(): void
    {
        $this->artisan('seve:scheduler-heartbeat')->assertFailed();
        config(['runtime.scheduler_enabled' => true]);
        $this->artisan('seve:scheduler-heartbeat')->assertSuccessful();
        $this->assertSame(now()->timestamp, Cache::get('operations:scheduler:last_seen'));
        $source = file_get_contents(base_path('routes/console.php'));
        $this->assertStringContainsString('->onOneServer()->withoutOverlapping(2)', $source);
        $this->assertStringNotContainsString('Schedule::command(\'security:prune', $source);
    }

    public function test_recovery_guards_reject_primary_and_unsafe_names_before_connecting(): void
    {
        foreach (['nutrition_saas', 'production', 'staging', 'seve_qa_recovery_x; DROP DATABASE x', 'seve_qa_recovery_primary'] as $name) {
            try {
                RecoveryRehearsal::validateNames($name, 'seve_qa_recovery_target', 'seve_qa_recovery_primary');
                $this->fail('Unsafe name accepted');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        RecoveryRehearsal::validateNames('seve_qa_recovery_source', 'seve_qa_recovery_target', 'nutrition_saas');
        $this->artisan('seve:recovery-rehearse --source=nutrition_saas --target=seve_qa_recovery_target --execute')->assertExitCode(2);
    }

    public function test_runtime_environment_reads_are_confined_to_configuration(): void
    {
        foreach (['app', 'bootstrap', 'routes'] as $directory) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($directory))) as $file) {
                if ($file->getExtension() !== 'php' || str_contains($file->getPathname(), 'bootstrap'.DIRECTORY_SEPARATOR.'cache')) {
                    continue;
                }
                $this->assertDoesNotMatchRegularExpression('/\benv\s*\(/', file_get_contents($file->getPathname()), $file->getFilename());
            }
        }
    }

    public function test_bearer_account_mail_remains_synchronous_and_queue_evidence_is_standard(): void
    {
        $this->assertFalse(is_subclass_of(AccountMessage::class, ShouldQueue::class));
        $this->assertTrue(Schema::hasTable('failed_jobs'));
        $this->assertDatabaseCount('failed_jobs', 0);
        $this->assertSame('database-uuids', config('queue.failed.driver'));
        $this->assertTrue(config('queue.connections.redis.after_commit'));
        $this->assertSame('sync', config('queue.default'));
        $this->assertStringNotContainsString('->queue(', file_get_contents(app_path('Services/Access/AccountMail.php')));
    }
}
