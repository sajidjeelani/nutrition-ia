@extends('layouts.preview-shell')

@section('page-title', __('layouts.admin_title'))
@section('layout')
<div class="workspace-layout admin-layout" data-layout-shell>
    <button class="workspace-backdrop" type="button" data-sidebar-close aria-label="{{ __('layouts.close_navigation') }}" tabindex="-1"></button>
    <aside class="workspace-sidebar admin-sidebar" id="admin-sidebar" data-sidebar aria-label="{{ __('layouts.admin_navigation') }}">
        <a class="admin-brand" href="#admin-preview-content"><span class="admin-brand__mark" aria-hidden="true">S</span><span><strong>{{ __('ui.brand') }}</strong><small>{{ __('layouts.admin_console') }}</small></span></a>
        <p class="admin-nav-label">{{ __('layouts.admin_management') }}</p>
        <nav class="admin-nav">
            @foreach([
                ['layouts.nav_dashboard', '⌂', true], ['layouts.admin_nutritionists', '◉'], ['layouts.admin_roles', '♙'], ['layouts.admin_plans', '◇'], ['layouts.admin_payments', '¤'], ['layouts.admin_languages', '文'], ['layouts.admin_translations', '≋'], ['layouts.admin_content', '▤'], ['layouts.admin_ai', '✳'], ['layouts.admin_system', '⚙'], ['layouts.admin_reports', '▥'], ['layouts.admin_audit', '≡'],
            ] as $item)
                <a class="admin-nav__link {{ !empty($item[2]) ? 'is-active' : '' }}" href="#admin-preview-content" @if(!empty($item[2])) aria-current="page" @endif><span aria-hidden="true">{{ $item[1] }}</span>{{ __($item[0]) }}</a>
            @endforeach
        </nav>
        <div class="admin-sidebar__bottom"><x-ui.language-switcher/></div>
    </aside>
    <div class="admin-main">
        <header class="admin-topbar"><button class="workspace-menu-toggle" type="button" data-sidebar-toggle aria-controls="admin-sidebar" aria-expanded="false" aria-label="{{ __('layouts.open_navigation') }}"><span aria-hidden="true">☰</span></button><div><span class="admin-topbar__overline">{{ __('layouts.admin_console') }}</span><strong>{{ __('layouts.admin_overview') }}</strong></div><span class="admin-topbar__spacer"></span><button class="workspace-icon-button" type="button" aria-label="{{ __('layouts.notifications') }}">♧<span class="notification-dot" aria-hidden="true"></span></button><x-ui.avatar name="{{ __('layouts.admin_sample_user') }}" tone="coral" size="sm"/></header>
        <main id="main-content" class="admin-content" tabindex="-1">@yield('content')</main>
    </div>
</div>
@endsection
