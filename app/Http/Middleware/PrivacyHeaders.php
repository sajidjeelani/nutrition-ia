<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class PrivacyHeaders
{
    public function handle(Request $r, Closure $next)
    {
        $response = $next($r);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
