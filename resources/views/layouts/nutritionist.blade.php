@extends('layouts.preview-shell')

@section('page-title')@yield('workspace-title', __('layouts.nutritionist_title'))@endsection
@section('layout')
@php($authenticatedWorkspace=auth()->check()&&!request()->routeIs('preview.*','poc.*'))
@php($sidebarUserName=$authenticatedWorkspace?auth()->user()->name:($currentPractitioner->display_name ?? __('layouts.sample_user')))
<div class="workspace-layout nutrition-layout" data-layout-shell>
    <button class="workspace-backdrop" type="button" data-sidebar-close aria-label="{{ __('layouts.close_navigation') }}" tabindex="-1"></button>
    <aside class="workspace-sidebar nutrition-sidebar" id="nutritionist-sidebar" data-sidebar aria-label="{{ __('layouts.nutrition_navigation') }}">
        <a class="workspace-brand" aria-label="{{ __('ui.brand') }}" href="{{ route($authenticatedWorkspace?'access.home':(isset($currentPractitioner)?'clinical.patients.index':'preview.nutritionist'), ['locale' => app()->getLocale()]) }}">@include('partials.brand')</a>
        <nav class="workspace-nav">
        @if($authenticatedWorkspace)
            @include('partials.access-navigation')
        @else
            @foreach([
                ['layouts.nav_dashboard', 'home', request()->routeIs('preview.nutritionist'), route($authenticatedWorkspace?'access.home':(isset($currentPractitioner)?'clinical.patients.index':'preview.nutritionist'), ['locale' => app()->getLocale()])], ['layouts.nav_patients', 'users', request()->routeIs('preview.patients.*','clinical.patients.*'), route(isset($currentPractitioner)?'clinical.patients.index':'preview.patients.index', ['locale' => app()->getLocale()])], ['layouts.nav_appointments', 'calendar', request()->routeIs('preview.appointments.*'), route('preview.appointments.index', ['locale' => app()->getLocale()])], ['layouts.nav_ai_consultations', 'spark', request()->routeIs('preview.consultations.*','clinical.consultations.*'), route(isset($currentPractitioner)?'clinical.consultations.index':'preview.consultations.index', ['locale' => app()->getLocale()])], ['layouts.nav_notes', 'notes', false, '#preview-content'], ['layouts.nav_plans', 'leaf', false, '#preview-content'], ['layouts.nav_documents', 'file', false, '#preview-content'], ['layouts.nav_settings', 'settings', false, '#preview-content'],
            ] as [$key, $icon, $active, $href])
                <a href="{{ $href }}" class="workspace-nav__link {{ $active ? 'is-active' : '' }}" @if($active) aria-current="page" @endif aria-label="{{ __($key) }}"><span class="workspace-nav__icon" aria-hidden="true"><x-ui.icon :name="$icon" /></span><span class="workspace-nav__text">{{ __($key) }}</span></a>
            @endforeach
        @endif
        </nav>
        <div class="workspace-sidebar__bottom">
            <a class="nutrition-sidebar__profile" href="{{ $authenticatedWorkspace?route('account.show',['locale'=>app()->getLocale()]):'#preview-content' }}" aria-label="{{ __('layouts.user_profile') }}: {{ $sidebarUserName }}">
                <x-ui.avatar :name="$sidebarUserName" size="sm"/><span class="nutrition-sidebar__profile-name">{{ $sidebarUserName }}</span>
            </a>
            <x-ui.language-switcher />
        </div>
    </aside>
    <div class="workspace-main">
        <header class="workspace-topbar">
            <button class="workspace-menu-toggle" type="button" data-sidebar-toggle aria-controls="nutritionist-sidebar" aria-expanded="false" aria-label="{{ __('layouts.open_navigation') }}"><span aria-hidden="true">☰</span></button>
            <div class="workspace-search"><x-ui.search name="nutritionist-search" :label="__('layouts.search_label')" :placeholder="__('layouts.search_placeholder')" /></div>
            @unless($authenticatedWorkspace)
                <div class="dropdown">
                    <button class="workspace-icon-button" id="practice-notifications" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('layouts.notifications') }}"><x-ui.icon name="bell" /><span class="notification-dot" aria-hidden="true"></span></button>
                    <ul class="dropdown-menu dropdown-menu-end notification-menu" aria-labelledby="practice-notifications"><li><h2 class="dropdown-header">{{ __('layouts.notifications_title') }}</h2></li><li><span class="dropdown-item-text">{{ __('layouts.notification_sample_one') }}</span></li><li><span class="dropdown-item-text">{{ __('layouts.notification_sample_two') }}</span></li></ul>
                </div>
            @endunless
            <div class="dropdown workspace-account">
                <button class="workspace-user" id="practice-user-menu" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('access.account') }}: {{ $sidebarUserName }}">
                    <x-ui.avatar :name="$sidebarUserName" size="sm" />
                    <span class="workspace-user__copy"><strong>{{ $sidebarUserName }}</strong><small>{{ __('access.account') }}</small></span>
                    <x-ui.icon name="chevron-down" class="workspace-user__chevron" />
                </button>
                <ul class="dropdown-menu dropdown-menu-end workspace-account__menu" aria-labelledby="practice-user-menu">
                    <li class="workspace-account__heading"><x-ui.avatar :name="$sidebarUserName" size="sm" /><span><strong>{{ $sidebarUserName }}</strong><small>{{ __('access.account') }}</small></span></li>
                    <li><hr class="dropdown-divider"></li>
                    @if($authenticatedWorkspace)
                        <li><a class="dropdown-item" href="{{ route('account.show',['locale'=>app()->getLocale()]) }}"><x-ui.icon name="user" />{{ __('access.account') }}</a></li>
                        @if(config('workspace-navigation.show_management_links'))<li><a class="dropdown-item" href="{{ route('practice.choose',['locale'=>app()->getLocale()]) }}"><x-ui.icon name="home" />{{ __('access.switch') }}</a></li>@endif
                        <li><hr class="dropdown-divider"></li>
                        <li><form method="post" action="{{ route('auth.logout',['locale'=>app()->getLocale()]) }}" data-access-form>@csrf<button class="dropdown-item" data-access-submit><x-ui.icon name="sign-out" />{{ __('access.logout') }}</button></form></li>
                    @else
                        <li><a class="dropdown-item" href="#preview-content"><x-ui.icon name="user" />{{ __('layouts.user_profile') }}</a></li>
                        <li><a class="dropdown-item" href="#preview-content"><x-ui.icon name="settings" />{{ __('layouts.nav_settings') }}</a></li>
                    @endif
                </ul>
            </div>
        </header>
        <main id="main-content" class="workspace-content" tabindex="-1">@yield('content')</main>
    </div>
</div>
@endsection
