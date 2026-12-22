<?php

/*
 * Production edge (load balancer / reverse proxy) trust. Local development needs none of this.
 * See docs/production/proxy-and-edge.md. Do not commit deployment-specific proxy addresses.
 */
return [
    // true only when every request reaches Laravel through the HTTPS load balancer.
    'behind_load_balancer' => env('EDGE_BEHIND_LOAD_BALANCER', false),

    // Comma-separated proxy IPs/CIDRs (e.g. the load balancer's private subnet). "*" is refused
    // unless edge.origin_private declares that the origin is unreachable except through the proxy.
    'trusted_proxies' => env('TRUSTED_PROXIES', ''),

    // Forwarded headers to accept from those proxies: for, proto, port, host. "for" and "proto" are
    // required; "host" is optional and never bypasses the canonical-host check.
    'trusted_headers' => env('TRUSTED_PROXY_HEADERS', 'for,proto,port'),

    // Infrastructure declaration (firewall/private network) required to justify wildcard trust.
    'origin_private' => env('EDGE_ORIGIN_PRIVATE', false),
];
