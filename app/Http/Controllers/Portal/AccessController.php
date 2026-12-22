<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Services\Access\CurrentPractice;
use App\Services\Portal\PortalAccessStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class AccessController extends Controller
{
    private function patient(string $id): Patient
    {
        $patient = Patient::where('practice_id', app(CurrentPractice::class)->resolve()->practice_id)->where('public_id', $id)->firstOrFail();
        Gate::authorize('managePortal', $patient);
        return $patient;
    }

    public function show(string $locale, string $patient)
    {
        return view('portal.access', ['patient' => $this->patient($patient)]);
    }

    public function invite(Request $r, string $locale, string $patient, PortalAccessStore $store)
    {
        $patient = $this->patient($patient);
        $data = $r->validate(['email' => ['required', 'email', 'max:180', 'confirmed']]);
        $url = $store->invite($patient, $data['email'], $locale);
        return response()->view('portal.access', ['patient' => $patient->fresh(), 'invitationUrl' => $url])
            ->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
    }

    public function update(Request $r, string $locale, string $patient, PortalAccessStore $store)
    {
        $data = $r->validate(['action' => ['required', 'in:revoke,suspend,reactivate']]);
        $store->change($this->patient($patient), $data['action']);
        return redirect()->route('portal.access', ['locale' => $locale, 'patient' => $patient])->with('access_status', __('access.saved'));
    }
}
