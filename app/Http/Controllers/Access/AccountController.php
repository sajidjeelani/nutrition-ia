<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

final class AccountController extends Controller
{
    public function show(Request $r)
    {
        return view($r->routeIs('patient.*') ? 'portal.account' : 'access.account');
    }

    public function update(Request $r)
    {
        $data = $r->validate(['name' => ['required', 'string', 'max:120'], 'locale' => ['required', Rule::in(array_keys(config('localization.supported')))]]);
        $r->user()->update($data);

        return redirect()->route($r->routeIs('patient.*') ? 'patient.account.show' : 'account.show', ['locale' => $data['locale']])->with('access_status', __('access.saved', [], $data['locale']));
    }

    public function password(Request $r)
    {
        $minimumLength = $r->routeIs('patient.account.*') ? config('security.patient_password_min') : 12;
        $data = $r->validate(['current_password' => ['required', 'current_password:web'], 'password' => ['required', 'confirmed', 'string', 'different:current_password', Password::min($minimumLength)->mixedCase()->numbers()->symbols(), 'max:128']]);
        $r->user()->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        \Illuminate\Support\Facades\DB::afterCommit(fn()=>app(\App\Services\Access\AccountMail::class)->send($r->user(),'password_changed'));
        $r->session()->regenerate();
        $r->session()->put('password_hash_web', $r->user()->password);

        return back()->with('access_status', __('access.password_updated'));
    }
}
