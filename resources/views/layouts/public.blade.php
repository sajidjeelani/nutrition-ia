@extends('layouts.preview-shell')

@section('page-title', __('layouts.public_title'))
@section('layout')
<div class="public-site">
    <header class="public-header">
        <nav class="navbar navbar-expand-lg container" aria-label="{{ __('layouts.public_navigation') }}">
            <a class="navbar-brand brand" href="#public-home">@include('partials.brand')</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#public-navigation" aria-controls="public-navigation" aria-expanded="false" aria-label="{{ __('ui.toggle_nav') }}"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="public-navigation">
                <div class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
                    <a class="nav-link" href="#public-features">{{ __('layouts.public_features') }}</a>
                    <a class="nav-link" href="#public-pricing">{{ __('layouts.public_pricing') }}</a>
                    <a class="nav-link" href="#public-contact">{{ __('layouts.public_contact') }}</a>
                    <div class="d-flex flex-column flex-lg-row align-items-lg-center gap-3 mt-3 mt-lg-0">
                        <x-ui.language-switcher />
                        <a class="public-login" href="{{ route('marketing.login', ['locale' => app()->getLocale()]) }}">{{ __('layouts.login') }}</a>
                        <a class="btn btn-primary" href="#register">{{ __('layouts.register') }}</a>
                    </div>
                </div>
            </div>
        </nav>
    </header>
    <main id="main-content" tabindex="-1">@yield('content')</main>
    <footer class="public-footer">
        <div class="container public-footer__inner">
            <a class="brand" href="#public-home">@include('partials.brand')</a>
            <p>{{ __('layouts.public_footer') }}</p>
            <nav aria-label="{{ __('layouts.footer_navigation') }}"><a href="#public-features">{{ __('layouts.public_features') }}</a><a href="#public-pricing">{{ __('layouts.public_pricing') }}</a><a href="#public-contact">{{ __('layouts.public_contact') }}</a></nav>
        </div>
    </footer>
</div>
@endsection
