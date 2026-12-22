<?php

namespace App\Http\Middleware;

use App\Services\Portal\CurrentPatient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class PatientPortal
{
    public function handle(Request $r, Closure $next)
    {
        // Voluntary closure also invalidates an already-established portal session.
        $closed = $r->user()?->patient()->where('portal_status', 'closed')->exists();
        if (! $r->user() || $r->user()->status !== 'active' || $closed) {
            if ($r->user()) {
                Auth::logout();
                $r->session()->invalidate();
                $r->session()->regenerateToken();
            }
            return redirect()->route('patient.login', ['locale' => app()->getLocale()]);
        }
        view()->share('portalPatient', app(CurrentPatient::class)->resolve());
        $r->session()->forget('current_practice_id');
        $response = $next($r);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        return $response;
    }
}
