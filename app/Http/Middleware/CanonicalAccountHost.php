<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
final class CanonicalAccountHost {
    public function handle(Request $r, Closure $next) {
        if (!app()->environment('local','testing')) abort_unless($r->getHost()===parse_url(config('app.url'),PHP_URL_HOST),400);
        return $next($r);
    }
}
