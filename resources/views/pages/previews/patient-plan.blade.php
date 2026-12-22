@extends('layouts.preview-shell')
@section('page-title', __('engagement.title'))
@push('styles')
    @vite(['resources/css/consultations.css','resources/css/patient-engagement.css'])
@endpush
@section('layout')
<div class="engagement-page" data-engagement-standalone>
    <header class="engagement-site-header"><div class="container"><a class="brand" href="{{ route('locale.home', ['locale'=>app()->getLocale()]) }}">@include('partials.brand')</a><x-ui.language-switcher /></div></header>
    <main id="main-content" class="container engagement-page-main" tabindex="-1">
        <h1 class="visually-hidden">{{ __('engagement.title') }}</h1>
        <x-nutrition-plan.engagement :plan="$plan" patient-name="Léa Martin" />
    </main>
</div>
@endsection
