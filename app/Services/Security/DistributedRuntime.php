<?php

namespace App\Services\Security;

final class DistributedRuntime
{
    /** Configuration contract only; never connects or falls back to another store. */
    public function issues(): array
    {
        $issues = [];
        if (config('runtime.multi_instance')) {
            if (config('session.driver') !== 'redis') {
                $issues[] = 'shared_redis_sessions_required';
            }
            $sessionStore = config('session.store') ?: 'redis';
            if (config("cache.stores.$sessionStore.driver") !== 'redis') {
                $issues[] = 'shared_redis_session_store_required';
            }
            foreach (['cache' => config('cache.default'), 'limiter' => config('cache.limiter') ?: config('cache.default')] as $purpose => $store) {
                if (config("cache.stores.$store.driver") !== 'redis') {
                    $issues[] = "shared_redis_{$purpose}_required";
                }
            }
            if (! config('session.encrypt')) {
                $issues[] = 'shared_session_encryption_required';
            }
            $connections = [config('session.connection') ?: 'default'];
            foreach ([config('cache.default'), config('cache.limiter') ?: config('cache.default')] as $store) {
                $connections[] = config("cache.stores.$store.connection") ?: 'default';
                $connections[] = config("cache.stores.$store.lock_connection") ?: config("cache.stores.$store.connection") ?: 'default';
            }
            if (config('runtime.queue_enabled')) {
                $connections[] = config('queue.connections.redis.connection');
            }
            foreach (array_unique($connections) as $connection) {
                $settings = config("database.redis.$connection", []);
                $url = parse_url((string) ($settings['url'] ?? '')) ?: [];
                if (($url['scheme'] ?? $settings['scheme'] ?? '') !== 'tls') {
                    $issues[] = 'redis_tls_required';
                }
                if (empty($url['pass']) && empty($settings['password'])) {
                    $issues[] = 'redis_authentication_required';
                }
                if (($settings['context']['stream']['verify_peer'] ?? false) !== true || ($settings['context']['stream']['verify_peer_name'] ?? false) !== true) {
                    $issues[] = 'redis_certificate_verification_required';
                }
                if (($settings['timeout'] ?? 0) <= 0 || ($settings['read_timeout'] ?? 0) <= 0) {
                    $issues[] = 'redis_bounded_timeouts_required';
                }
            }
        }
        if (config('runtime.queue_enabled')) {
            if (config('queue.default') !== 'redis') {
                $issues[] = 'shared_redis_queue_required';
            }
            if (config('queue.failed.driver') !== 'database-uuids') {
                $issues[] = 'standard_failed_job_storage_required';
            }
            if ((int) config('runtime.worker_timeout') <= 0 || (int) config('runtime.worker_timeout') >= (int) config('queue.connections.redis.retry_after')) {
                $issues[] = 'queue_timeout_must_precede_retry';
            }
            if (config('queue.connections.redis.after_commit') !== true) {
                $issues[] = 'queue_after_commit_required';
            }
        }

        return array_values(array_unique($issues));
    }
}
