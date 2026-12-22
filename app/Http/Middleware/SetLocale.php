<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->route('locale');
        abort_unless(array_key_exists($locale, config('localization.supported')), 404);

        App::setLocale($locale);
        $request->session()->put('locale', $locale);

        return $next($request);
    }
}
