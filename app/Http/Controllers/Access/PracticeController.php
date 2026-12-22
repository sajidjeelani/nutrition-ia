<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use App\Services\Access\CurrentPractice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Services\Security\SafeLog as Log;
use Illuminate\Validation\Rule;

final class PracticeController extends Controller
{
    public function choose()
    {
        return view('access.choose', ['memberships' => app(CurrentPractice::class)->memberships()]);
    }

    public function select(Request $r, string $locale)
    {
        $data = $r->validate(['membership' => ['required', 'uuid']]);
        $m = app(CurrentPractice::class)->memberships()->firstWhere('public_id', $data['membership']);
        abort_unless($m, 404);
        app(\App\Services\Audit\AuditLogger::class)->record('practice.selected', $m);
        $r->session()->regenerate();
        $r->session()->forget('url.intended');
        $r->session()->put('current_practice_id', $m->practice_id);

        return redirect()->route('access.home', ['locale' => $locale]);
    }

    public function settings()
    {
        Gate::authorize('practice');

        return view('access.practice', ['practice' => app(CurrentPractice::class)->resolve()->practice]);
    }

    public function update(Request $r, string $locale)
    {
        Gate::authorize('practice');
        $data = $r->validate(['name' => ['required', 'string', 'max:180'], 'default_locale' => ['required', Rule::in(array_keys(config('localization.supported')))], 'timezone' => ['required', 'timezone']]);
        app(CurrentPractice::class)->resolve()->practice->update($data);

        return back()->with('access_status', __('access.saved'));
    }
}
