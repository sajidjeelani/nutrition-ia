<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
final class DevelopmentSurface
{
    public function handle(Request $r, Closure $next)
    {
        if ($r->is('*/previews', '*/previews/*', '*/development/*', '*/poc/*', '*/ui-kit')) {
            abort_unless(app()->environment('local', 'testing') && config('security.development_routes'), 404);
        }
        return $next($r);
    }
}
