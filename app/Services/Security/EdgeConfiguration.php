<?php

namespace App\Services\Security;

use Illuminate\Http\Request;

/** Validates the configured proxy trust boundary. Any invalid setting trusts no proxy at all. */
final class EdgeConfiguration
{
    private const HEADERS = [
        'for' => Request::HEADER_X_FORWARDED_FOR,
        'proto' => Request::HEADER_X_FORWARDED_PROTO,
        'port' => Request::HEADER_X_FORWARDED_PORT,
        'host' => Request::HEADER_X_FORWARDED_HOST,
    ];

    public function behindLoadBalancer(): bool
    {
        return config('edge.behind_load_balancer') === true;
    }

    /** @return list<string> */
    public function entries(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) config('edge.trusted_proxies'))), 'strlen'));
    }

    /** @return list<string> */
    public function headerNames(): array
    {
        return array_values(array_unique(array_filter(array_map(fn ($h) => strtolower(trim($h)), explode(',', (string) config('edge.trusted_headers'))), 'strlen')));
    }

    public function wildcard(): bool
    {
        return $this->entries() === ['*'];
    }

    public function mode(): string
    {
        return ! $this->behindLoadBalancer() ? 'direct' : ($this->wildcard() ? 'load_balancer_wildcard' : 'load_balancer');
    }

    /** Proxies Laravel may trust for this request; empty when disabled or misconfigured (fail closed). */
    public function proxies(): array
    {
        if (! $this->behindLoadBalancer() || $this->issues()) {
            return [];
        }

        return $this->wildcard() ? ['0.0.0.0/0', '::/0'] : $this->entries();
    }

    public function headers(): int
    {
        return array_reduce($this->headerNames(), fn ($bits, $name) => $bits | (self::HEADERS[$name] ?? 0), 0);
    }

    /** Bounded diagnostic codes; never echoes addresses. */
    public function issues(): array
    {
        $entries = $this->entries();
        if (! $this->behindLoadBalancer()) {
            return $entries ? ['trusted_proxies_without_edge_mode'] : [];
        }
        $issues = [];
        if (! $entries) {
            $issues[] = 'trusted_proxies_missing';
        } elseif (in_array('*', $entries, true)) {
            if (count($entries) > 1 || config('edge.origin_private') !== true) $issues[] = 'trusted_proxies_wildcard_unjustified';
        } elseif (array_filter($entries, fn ($e) => ! $this->validEntry($e))) {
            $issues[] = 'trusted_proxies_invalid';
        }
        $names = $this->headerNames();
        if (array_diff($names, array_keys(self::HEADERS))) $issues[] = 'trusted_proxy_headers_invalid';
        if (! in_array('for', $names, true) || ! in_array('proto', $names, true)) $issues[] = 'trusted_proxy_headers_incomplete';

        return $issues;
    }

    private function validEntry(string $entry): bool
    {
        [$ip, $mask] = array_pad(explode('/', $entry, 2), 2, null);
        if (! filter_var($ip, FILTER_VALIDATE_IP)) return false;
        if ($mask === null) return true;
        $max = str_contains($ip, ':') ? 128 : 32;

        // A /0 range is wildcard trust in disguise and must use the explicit, justified "*" form.
        return ctype_digit($mask) && (int) $mask >= 1 && (int) $mask <= $max;
    }
}
