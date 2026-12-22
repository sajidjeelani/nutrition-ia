<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class StaffIdentity
{
    public function handle(Request $r, Closure $next)
    {
        abort_if($r->user()->patient()->exists(), 403);
        return $next($r);
    }
}
