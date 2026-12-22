<?php

namespace App\Http\Middleware;

use App\Services\Security\EdgeConfiguration;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;

/**
 * Laravel's TrustProxies, fed from config/edge.php at request time. Header parsing stays in
 * Symfony/Laravel. Unlike the parent, nothing is trusted implicitly (no hosting-platform defaults).
 */
final class TrustEdgeProxies extends TrustProxies
{
    protected function setTrustedProxyIpAddresses(Request $request)
    {
        $proxies = app(EdgeConfiguration::class)->proxies();
        if ($proxies) {
            $this->setTrustedProxyIpAddressesToSpecificIps($request, $proxies);
        }
    }

    protected function headers()
    {
        return app(EdgeConfiguration::class)->headers();
    }
}
