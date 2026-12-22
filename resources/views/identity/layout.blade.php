@extends('layouts.marketing')
@section('seo-prefix', 'identity')
@section('content')
<section class="marketing-login-page"><div class="container py-4"><div class="row justify-content-center"><div class="col-12 col-md-9 col-lg-7 col-xl-6">
<div class="card ui-card p-4 p-md-5"><a class="brand mb-4" href="{{ route('locale.home',['locale'=>app()->getLocale()]) }}">@include('partials.brand')</a>
<h1 class="h3 mw-100 mb-3">@yield('heading')</h1>
@if(session('status'))<div class="alert alert-info" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $error)<p class="mb-1">{{ $error }}</p>@endforeach</div>@endif
@yield('security-content')
<hr class="my-4"><p class="small text-muted">{{ __(isset($patient)?'identity.recovery_help':'identity.help') }}</p>
@auth<form method="post" action="{{ route('auth.logout',['locale'=>app()->getLocale()]) }}">@csrf<button class="btn btn-outline-secondary" type="submit">{{ __('identity.logout') }}</button></form>@else<a href="{{ route(($patient??false)?'patient.login':'marketing.login',['locale'=>app()->getLocale()]) }}">{{ __($patient??false?'portal.login':'identity.back_login') }}</a>@endauth
</div></div></div></div></section>
@endsection
