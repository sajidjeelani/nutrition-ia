@extends('identity.layout')
@section('heading',__('identity.challenge'))
@section('security-content')
<p>{{ __('identity.challenge_copy') }}</p>
<form method="post" action="{{ route('identity.challenge.store',['locale'=>app()->getLocale()]) }}">@csrf
@include('identity.proof-field')
@include('identity.trust-field')
<button class="btn btn-primary mt-3" type="submit">{{ __('identity.continue') }}</button></form>
@endsection
