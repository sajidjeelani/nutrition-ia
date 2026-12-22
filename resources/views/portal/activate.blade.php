@extends('portal.layout')
@section('portal-content')
<section class="portal-auth card"><p class="eyebrow">{{ __('portal.title') }}</p><h1>{{ __('portal.activate') }}</h1><p>{{ __('portal.activation_copy') }}</p><p class="text-break"><strong>{{ $email }}</strong></p>
<form method="post" action="{{ route('patient.activate.store',['locale'=>app()->getLocale(),'token'=>$token]) }}" data-access-form>@csrf
@foreach(['password'=>'new_password','password_confirmation'=>'confirm_password'] as $field=>$label)<label class="form-label" for="activate-{{ $field }}">{{ __('access.'.$label) }}</label><input class="form-control mb-4" id="activate-{{ $field }}" name="{{ $field }}" type="password" required minlength="{{ config('security.patient_password_min') }}" maxlength="128" autocomplete="new-password">@endforeach
<p class="small text-secondary">{{ __('portal.password_hint', ['count' => config('security.patient_password_min')]) }}</p><button class="btn btn-primary w-100" data-access-submit>{{ __('portal.activate_button') }}</button></form></section>
@endsection
