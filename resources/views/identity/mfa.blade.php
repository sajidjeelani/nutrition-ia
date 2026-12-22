@extends('identity.layout')
@section('heading',__('identity.security'))
@section('security-content')
@if($user->two_factor_confirmed_at)<div class="alert alert-success" role="status">{{ __('identity.active') }}</div>@endif
@if($mode==='password')
<p>{{ __('identity.confirm_first') }}</p>
<form method="post" action="{{ route('identity.password.confirm',['locale'=>app()->getLocale()]) }}">@csrf
<label class="form-label" for="current-password">{{ __('identity.current_password') }}</label><input class="form-control mb-3" id="current-password" name="current_password" type="password" autocomplete="current-password" required maxlength="256">
<button type="submit" class="btn btn-primary">{{ __('identity.confirm') }}</button></form>
@elseif($mode==='stepup')
<p>{{ __('identity.challenge_copy') }}</p><form method="post" action="{{ route('identity.mfa.stepup',['locale'=>app()->getLocale()]) }}">@csrf @include('identity.proof-field') @include('identity.trust-field')<button class="btn btn-primary mt-3" type="submit">{{ __('identity.continue') }}</button></form>
@elseif($mode==='setup')
<p>{{ __('identity.setup_copy') }}</p>
@if($user->two_factor_secret)
<div class="text-center my-4" role="img" aria-label="{{ __('identity.qr') }}">{!! $user->twoFactorQrCodeSvg() !!}</div>
<p class="small">{{ __('identity.manual_key') }}</p><code class="d-block text-break mb-4">{{ \Illuminate\Support\Facades\Crypt::decrypt($user->two_factor_secret) }}</code>
<form method="post" action="{{ route('identity.mfa.confirm',['locale'=>app()->getLocale()]) }}">@csrf @include('identity.proof-field')<button type="submit" class="btn btn-primary mt-3">{{ __('identity.enable') }}</button></form>
@else
<form method="post" action="{{ route('identity.mfa.begin',['locale'=>app()->getLocale()]) }}">@csrf<button type="submit" class="btn btn-primary">{{ __('identity.begin') }}</button></form>
@endif
@else
@if(!$user->two_factor_recovery_acknowledged_at)<div class="alert alert-warning">{{ __('identity.codes_lost') }}</div>@endif
<p>{{ __('identity.manage_copy') }}</p><form method="post" action="{{ route('identity.mfa.change',['locale'=>app()->getLocale()]) }}">@csrf @include('identity.proof-field')
<div class="d-flex flex-wrap gap-2 mt-3"><button type="submit" class="btn btn-primary" name="operation" value="regenerate">{{ __('identity.regenerate') }}</button><button type="submit" class="btn btn-outline-danger" name="operation" value="disable">{{ __('identity.disable') }}</button></div></form>
@endif
@if($user->two_factor_confirmed_at && (int) config('mfa.trusted_device_days') > 0)
<section class="border-top pt-4 mt-4" aria-labelledby="trusted-devices-heading">
<h2 class="fs-6 fw-semibold mb-2" id="trusted-devices-heading">{{ __('identity.trusted_devices') }}</h2>
<p class="small mb-3">{{ trans_choice('identity.trusted_devices_count', $trustedDevices, ['count' => $trustedDevices, 'days' => (int) config('mfa.trusted_device_days')]) }}</p>
@if($trustedDevices > 0)
<form method="post" action="{{ route('identity.mfa.devices.revoke',['locale'=>app()->getLocale()]) }}">@csrf<button type="submit" class="btn btn-outline-secondary btn-sm">{{ __('identity.revoke_devices') }}</button></form>
@endif
</section>
@endif
<div class="d-flex flex-wrap gap-3 mt-4"><a href="{{ route('identity.verify.notice',['locale'=>app()->getLocale()]) }}">{{ __('identity.verify') }}</a><a href="{{ route('access.home',['locale'=>app()->getLocale()]) }}">{{ __('identity.application') }}</a></div>
@endsection
