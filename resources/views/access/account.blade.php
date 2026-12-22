@extends('access.layout')
@section('access-content')
<a class="btn btn-outline-primary mb-4" href="{{ route('identity.mfa.show',['locale'=>app()->getLocale()]) }}">{{ __('identity.security') }}</a>
@include('access.account-forms')
@endsection
