<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php($seoPrefix = trim($__env->yieldContent('seo-prefix', 'marketing')))
    <meta name="description" content="{{ __($seoPrefix.'.meta_description') }}">
    @if(request()->routeIs('identity.*','patient.password.*','team.activate*'))
    <meta name="robots" content="noindex, nofollow">
    @else
    <link rel="canonical" href="{{ url()->current() }}">
    @endif
    @foreach(config('localization.supported') as $code => $language)
        <link rel="alternate" hreflang="{{ $code }}" href="{{ request()->routeIs('identity.*','patient.password.*','team.activate*') ? \App\Support\LocaleUrl::for(request(), $code) : route(request()->route()->getName(), ['locale'=>$code]) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ request()->routeIs('identity.*','patient.password.*','team.activate*') ? \App\Support\LocaleUrl::for(request(), config('localization.default')) : route(request()->route()->getName(), ['locale'=>config('localization.default')]) }}">
    <meta name="theme-color" content="#112C4A">
    <link rel="preload" href="{{ Vite::asset('resources/fonts/inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ Vite::asset('resources/fonts/plus-jakarta-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <title>{{ __($seoPrefix.'.meta_title') }}</title>
    @vite(['resources/css/app.css', 'resources/css/marketing.css', 'resources/js/app.js'])
</head>
<body class="marketing-site">
    <a class="skip-link" href="#main-content">{{ __('ui.skip') }}</a>
    @include('partials.marketing.header')
    <main id="main-content" tabindex="-1">@yield('content')</main>
    @include('partials.marketing.footer')
</body>
</html>

