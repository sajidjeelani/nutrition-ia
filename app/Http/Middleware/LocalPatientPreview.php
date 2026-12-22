<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class LocalPatientPreview
{
    public function handle(Request $r, Closure $next)
    {
        abort_unless(app()->environment(['local', 'testing']), 403);

        return $next($r);
    }
}
