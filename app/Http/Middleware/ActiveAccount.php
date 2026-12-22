<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class ActiveAccount
{
    public function handle(Request $r, Closure $next)
    {
        if ($r->user()->status !== 'active') {
            Auth::logout();
            $r->session()->invalidate();
            $r->session()->regenerateToken();

            return redirect()->route('marketing.login', ['locale' => app()->getLocale()])->withErrors(['email' => __('access.credentials')]);
        } $response = $next($r);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
