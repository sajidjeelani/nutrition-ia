<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ __('layouts.meta_description') }}">
    <meta name="theme-color" content="#17324D">
    <title>@yield('page-title', __('layouts.preview_title')) · {{ __('ui.brand') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="{{ trim(($bodyClass ?? '').' '.$__env->yieldContent('body-class')) }}">
    <a class="skip-link" href="#main-content">{{ __('ui.skip') }}</a>
    @yield('layout')
</body>
</html>
