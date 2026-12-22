<?php

namespace App\Http\Middleware;

use App\Services\Clinical\CurrentPractitioner;
use Closure;
use Illuminate\Http\Request;

final class ClinicalContext
{
    public function handle(Request $request, Closure $next)
    {
        $practitioner = app(CurrentPractitioner::class)->resolve();
        view()->share('currentPractitioner', $practitioner);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
