@extends('identity.layout')
@section('heading', isset($invitation) ? __('team.activate_title') : __('team.invalid_title'))
@section('security-content')
@isset($invitation)
<p>{{ __('team.activate_copy', ['practice' => $invitation->practice->name, 'role' => __('access.'.$invitation->role)]) }}</p>
<p class="text-break"><strong>{{ $invitation->email }}</strong></p>
<form method="post" action="{{ route('team.activate.store', ['locale' => app()->getLocale(), 'token' => $token]) }}" data-access-form>@csrf
@foreach(['password' => 'new_password', 'password_confirmation' => 'confirm_password'] as $field => $label)
<label class="form-label" for="activate-{{ $field }}">{{ __('access.'.$label) }}</label>
<input class="form-control mb-3" id="activate-{{ $field }}" name="{{ $field }}" type="password" required minlength="12" maxlength="128" autocomplete="new-password" @if($field === 'password') aria-describedby="activate-hint" @endif>
@endforeach
<p class="small text-secondary" id="activate-hint">{{ __('access.password_hint') }}</p>
<button class="btn btn-primary" data-access-submit>{{ __('team.activate_button') }}</button></form>
@else
<p role="alert">{{ $message }}</p>
@endisset
@endsection
