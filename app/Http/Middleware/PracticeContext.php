<?php

namespace App\Http\Middleware;

use App\Services\Access\CurrentPractice;
use Closure;
use Illuminate\Http\Request;

final class PracticeContext
{
    public function handle(Request $r, Closure $next)
    {
        $context = app(CurrentPractice::class);
        $members = $context->memberships();
        abort_if($members->isEmpty(), 403, __('access.no_practice'));
        $membership = $context->selected();
        if (! $membership) {
            return redirect()->route('practice.choose', ['locale' => app()->getLocale()]);
        }view()->share('currentMembership', $membership);
        view()->share('currentPractice', $membership->practice);

        return $next($r);
    }
}
