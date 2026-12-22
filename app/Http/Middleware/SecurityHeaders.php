<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
final class SecurityHeaders
{
    public function handle(Request $r, Closure $next)
    {
        $r->attributes->set('security_request_id', (string) Str::uuid());
        $local = app()->environment('local', 'testing');
        // Fail before routing outside development, even when configuration is cached.
        if (! $local && $r->is('*/previews','*/previews/*','*/development/*','*/poc/*','*/ui-kit')) { $response = response('Not found.',404); }
        elseif (! $local && (! $r->isSecure() || app(\App\Services\Security\ProductionSafety::class)->issues() || app(\App\Services\Security\ProductionSafety::class)->hasDevelopmentIdentities())) {
            $response = response('Service unavailable.', 503);
        } else { $response = $next($r); }
        $scripts = "'self'"; $connect = "'self'"; $assetOrigins = $local ? " http://localhost:5173 http://127.0.0.1:5173" : "";
        if ($local) {
            $scripts .= ' http://localhost:5173 http://127.0.0.1:5173';
            $connect .= ' http://localhost:5173 http://127.0.0.1:5173 ws://localhost:5173 ws://127.0.0.1:5173';
        }
        $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src $scripts; style-src 'self' 'unsafe-inline'$assetOrigins; img-src 'self' data: blob:; font-src 'self'$assetOrigins; connect-src $connect; media-src 'self' blob:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; frame-src 'none'");
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Permissions-Policy', 'microphone=(self), camera=(), geolocation=()');
        $response->headers->set('X-Request-ID', $r->attributes->get('security_request_id'));
        if ($r->user() || $r->routeIs('identity.*','patient.password.*','marketing.login','auth.login','auth.logout','patient.login','patient.authenticate','patient.activate','patient.activate.store','team.activate','team.activate.store','patient.logout') || ! $local && $response->getStatusCode() === 503) $response->headers->set('Cache-Control', 'no-store, private');
        if (! $local && $r->isSecure()) $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        return $response;
    }
}
