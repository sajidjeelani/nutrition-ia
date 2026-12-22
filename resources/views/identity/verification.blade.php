@extends('identity.layout')
@section('heading',__('identity.verify'))
@section('security-content')
<p>{{ __($user->hasVerifiedEmail()?'identity.verified':'identity.verify_copy') }}</p>
@if(!$user->hasVerifiedEmail())<form method="post" action="{{ route('identity.verify.send',['locale'=>app()->getLocale()]) }}">@csrf<button class="btn btn-primary" type="submit">{{ __('identity.send_link') }}</button></form>@endif
<a class="d-inline-block mt-4" href="{{ route('identity.mfa.show',['locale'=>app()->getLocale()]) }}">{{ __('identity.security') }}</a>
@endsection
