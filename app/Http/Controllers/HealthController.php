<?php

namespace App\Http\Controllers;

final class HealthController
{
    public function __invoke()
    {
        // Liveness only. Dependency readiness belongs on a restricted operations channel.
        return response()->json(['status' => 'ok'])
            ->header('Cache-Control', 'no-store, private');
    }
}
