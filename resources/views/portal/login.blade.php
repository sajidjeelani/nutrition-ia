@extends('portal.layout')
@section('portal-content')
<section class="portal-auth card"><p class="eyebrow">{{ __('portal.title') }}</p><h1>{{ __('portal.welcome') }}</h1><p class="text-secondary mb-4">{{ __('portal.login_copy') }}</p>
<form method="post" action="{{ route('patient.authenticate',['locale'=>app()->getLocale()]) }}" data-access-form>@csrf
<label for="patient-email" class="form-label">{{ __('access.email') }}</label><input id="patient-email" class="form-control mb-4" name="email" type="email" value="{{ old('email') }}" required maxlength="180" autocomplete="username">
<label for="patient-password" class="form-label">{{ __('access.password') }}</label><div class="input-group mb-4"><input id="patient-password" class="form-control" name="password" type="password" required maxlength="256" autocomplete="current-password"><button class="btn btn-outline-primary" type="button" data-password-toggle aria-controls="patient-password" aria-pressed="false" data-show="{{ __('portal.show') }}" data-hide="{{ __('portal.hide') }}" data-show-label="{{ __('portal.show') }}" data-hide-label="{{ __('portal.hide') }}">{{ __('portal.show') }}</button></div>
<button class="btn btn-primary w-100" data-access-submit>{{ __('portal.login') }}</button></form><p class="small text-secondary mt-4 mb-0">{{ __('portal.invitation_hint') }}</p>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
<a class="d-block mt-3" href="{{ route('patient.password.request',['locale'=>app()->getLocale()]) }}">{{ __('identity.forgot') }}</a>
<a class="mt-3" href="{{ route('locale.home',['locale'=>app()->getLocale()]) }}">{{ __('portal.back_home') }}</a></section>
@endsection
