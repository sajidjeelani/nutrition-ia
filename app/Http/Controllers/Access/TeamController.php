<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use App\Models\PracticeMembership;
use App\Models\Practitioner;
use App\Models\StaffInvitation;
use App\Services\Access\StaffOnboarding;
use App\Services\Access\CurrentPractice;
use App\Services\Access\TeamStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

final class TeamController extends Controller
{
    public function index()
    {
        return view('access.team', $this->data());
    }

    /** Team page data for the current practice only. Invitation token hashes are never selected. */
    public function data(): array
    {
        Gate::authorize('team');
        $m = app(CurrentPractice::class)->resolve();

        return [
            'members' => $m->practice->hasMany(PracticeMembership::class)->with('user')->orderBy('id')->get(),
            'profiles' => Practitioner::where('practice_id', $m->practice_id)->get()->keyBy('user_id'),
            'invitations' => StaffInvitation::where('practice_id', $m->practice_id)->where('status', '!=', 'accepted')
                ->latest('id')->limit(25)->get(['public_id', 'name', 'email', 'role', 'status', 'delivery', 'expires_at']),
            'onboarding' => app(StaffOnboarding::class)->mode(),
        ];
    }

    public function create(Request $r)
    {
        Gate::authorize('team');
        abort_unless(app()->environment(['local', 'testing']), 403);
        $r->merge(['email' => mb_strtolower(trim((string) $r->input('email')))]);
        $data = $r->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:180', Rule::unique('users')], 'password' => ['required', 'string', Password::min(12)->mixedCase()->numbers()->symbols(), 'max:128'], 'role' => ['required', Rule::in(['owner', 'admin', 'practitioner'])], 'profession' => ['nullable', 'required_if:role,practitioner', 'string', 'max:180'], 'locale' => ['required', Rule::in(array_keys(config('localization.supported')))]]);
        app(TeamStore::class)->create($data);

        return back()->with('access_status', __('access.member_created'));
    }

    public function update(Request $r, string $locale, string $membership)
    {
        $data = $r->validate(['role' => ['required', Rule::in(['owner', 'admin', 'practitioner'])], 'status' => ['required', Rule::in(['active', 'suspended', 'invited'])]]);
        app(TeamStore::class)->update($membership, $data);

        return back()->with('access_status', __('access.saved'));
    }
}
