@extends('identity.layout')
@section('heading',__($reset?'identity.reset':'identity.forgot'))
@section('security-content')
<p>{{ __($patient?'identity.patient_recovery':'identity.staff_recovery') }}</p>
<form method="post" action="{{ route(($patient?'patient.password.':'identity.password.').($reset?'update':'email'),['locale'=>app()->getLocale()]) }}">@csrf
@if($reset)<input type="hidden" name="token" value="{{ $token }}">@endif
<div class="mb-3"><label class="form-label" for="recovery-email">{{ __('identity.email') }}</label><input class="form-control" id="recovery-email" name="email" type="email" autocomplete="email" required maxlength="180" value="{{ old('email',request('email')) }}"></div>
@if($reset)
<p id="password-policy" class="small text-muted">{{ $patient ? __('portal.password_hint', ['count' => config('security.patient_password_min')]) : __('identity.policy') }}</p>
@foreach(['password'=>'identity.new_password','password_confirmation'=>'identity.repeat_password'] as $field=>$label)<div class="mb-3"><label class="form-label" for="{{ $field }}">{{ __($label) }}</label><input class="form-control" type="password" id="{{ $field }}" name="{{ $field }}" autocomplete="new-password" required minlength="{{ $patient ? config('security.patient_password_min') : 12 }}" maxlength="128" aria-describedby="password-policy"></div>@endforeach
@endif
<button class="btn btn-primary" type="submit">{{ __($reset?'identity.reset':'identity.send_link') }}</button></form>
@endsection
