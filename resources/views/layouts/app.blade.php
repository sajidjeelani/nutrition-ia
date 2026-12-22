<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ __('ui.meta_description') }}">
    <meta name="theme-color" content="#17324D">
    <title>{{ __('ui.page_title') }} · {{ __('ui.brand') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main-content">{{ __('ui.skip') }}</a>
    @include('partials.header')
    <main id="main-content" tabindex="-1">@yield('content')</main>
    @include('partials.footer')
</body>
</html>
