@extends('layouts.preview-shell')
@section('page-title',__('portal.title'))
@section('layout')
<div class="portal-shell">
<header class="portal-header"><div class="container d-flex align-items-center justify-content-between gap-3 py-3">
<a class="brand" href="{{ isset($portalPatient) ? route('patient.home',['locale'=>app()->getLocale()]) : route('locale.home',['locale'=>app()->getLocale()]) }}" aria-label="{{ __('ui.brand') }}">@include('partials.brand')</a>
<div class="d-flex align-items-center gap-3"><x-ui.language-switcher/>@isset($portalPatient)<form method="post" action="{{ route('patient.logout',['locale'=>app()->getLocale()]) }}" data-access-form>@csrf<button class="btn btn-sm btn-outline-primary" data-access-submit>{{ __('access.logout') }}</button></form>@endisset</div>
</div></header>
@isset($portalPatient)<nav class="portal-nav" aria-label="{{ __('portal.navigation') }}"><div class="container portal-nav__items">@foreach(['home'=>'today','plan'=>'plan','progress'=>'progress','account.show'=>'account','privacy.index'=>'privacy','help'=>'help'] as $route=>$label)<a class="{{ request()->routeIs('patient.'.$route) || ($route==='privacy.index' && request()->routeIs('patient.privacy.*')) || ($route==='plan' && request()->routeIs('patient.plans.*')) || ($route==='progress' && request()->routeIs('patient.checkins*')) ? 'is-active' : '' }}" href="{{ route('patient.'.$route,['locale'=>app()->getLocale()]) }}" @if(request()->routeIs('patient.'.$route)) aria-current="page" @endif>{{ $label==='privacy' ? __('privacy.title') : ($label==='help' ? __('help.title') : __('portal.'.$label)) }}</a>@endforeach</div></nav>@endisset
<main id="main-content" tabindex="-1" class="container portal-main">
@if(session('portal_status') || session('access_status'))<p class="alert alert-success" role="status">{{ session('portal_status') ?? session('access_status') }}</p>@endif
@if($errors->any())<div class="alert alert-danger" role="alert" tabindex="-1"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('portal-content')
</main><footer class="portal-footer container">{{ __('portal.footer') }}</footer>
</div>
@endsection
