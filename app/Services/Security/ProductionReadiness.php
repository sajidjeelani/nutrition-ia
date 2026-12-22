<?php

namespace App\Services\Security;

final class ProductionReadiness
{
    /** Bounded diagnostic codes; no external requests, writes or secret output. */
    public function issues(): array
    {
        $issues = [];
        $host = config('production.canonical_host');
        if (! is_string($host) || $host === '' || $host !== parse_url((string) config('app.url'), PHP_URL_HOST)) {
            $issues[] = 'canonical_host_unconfirmed';
        }
        if (! config('production.hosting_region')) $issues[] = 'hosting_region_unconfirmed';
        if (config('production.secret_management') !== true) $issues[] = 'secret_management_unconfirmed';
        foreach (['backup_verified_at', 'restore_verified_at'] as $key) {
            $date = config('production.'.$key);
            $valid = is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
                && ($parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date))
                && $parsed->format('Y-m-d') === $date && $date <= now()->format('Y-m-d');
            if (! $valid || $date < now()->subDays(90)->format('Y-m-d')) $issues[] = $key.'_missing_or_stale';
        }
        if (config('production.monitoring_ready') !== true) $issues[] = 'monitoring_unconfirmed';
        if (config('database.default') !== 'mysql') $issues[] = 'production_mysql_required';
        if (strtolower((string) config('database.connections.mysql.username')) === 'root') $issues[] = 'runtime_database_root_forbidden';
        if (! extension_loaded('pdo_mysql') || ! config('database.connections.mysql.options.'.(PHP_VERSION_ID >= 80500 ? \Pdo\Mysql::ATTR_SSL_CA : \PDO::MYSQL_ATTR_SSL_CA))) {
            $issues[] = 'database_tls_ca_unconfirmed';
        }
        if (config('ai.enabled') === true) {
            foreach (array_unique(['openai', (string) config('voice-poc.primary_provider')]) as $provider) {
                if (config('ai.providers.'.$provider) !== 'APPROVED') $issues[] = 'ai_provider_approval_missing';
            }
        }
        return array_values(array_unique($issues));
    }
}
