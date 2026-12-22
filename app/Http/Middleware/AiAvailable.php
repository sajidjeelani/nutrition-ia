<?php

namespace App\Http\Middleware;

use App\Services\AI\AiAvailability;
use App\Services\AI\AiPipelineException;
use Closure;
use Illuminate\Http\Request;

final class AiAvailable
{
    public function handle(Request $request, Closure $next)
    {
        try {
            app(AiAvailability::class)->ensureAvailable();
        } catch (AiPipelineException $exception) {
            $locale = $request->route('locale') ?? config('localization.default');
            return response()->json(['message' => $exception->userMessage($locale)], 503)
                ->header('Cache-Control', 'no-store, private');
        }

        return $next($request);
    }
}
