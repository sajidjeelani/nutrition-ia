@extends('layouts.preview-shell')

@section('page-title', __('layouts.patient_title'))
@section('layout')
<div class="patient-layout">
    <header class="patient-header"><nav class="navbar navbar-expand-lg container" aria-label="{{ __('layouts.patient_navigation') }}">
        <a class="navbar-brand brand" href="#patient-home">@include('partials.brand')<span class="patient-brand-caption">{{ __('layouts.patient_space') }}</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#patient-navigation" aria-controls="patient-navigation" aria-expanded="false" aria-label="{{ __('ui.toggle_nav') }}"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="patient-navigation"><div class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
            @foreach([['layouts.patient_dashboard', '#patient-home', true], ['layouts.patient_plan', '#patient-plan', false], ['layouts.patient_appointments', '#patient-appointments', false], ['layouts.patient_progress', '#patient-progress', false], ['layouts.patient_documents', '#patient-documents', false], ['layouts.patient_profile', '#patient-profile', false]] as [$key, $href, $active])
                <a class="nav-link patient-nav-link {{ $active ? 'is-active' : '' }}" href="{{ $href }}" @if($active) aria-current="page" @endif>{{ __($key) }}</a>
            @endforeach
            <x-ui.language-switcher />
            <x-ui.avatar :name="__('layouts.patient_sample_name')" tone="sand" size="sm"/>
        </div></div>
    </nav></header>
    <main id="main-content" class="patient-content container" tabindex="-1">@yield('content')</main>
    <footer class="patient-footer"><div class="container"><span>{{ __('layouts.patient_footer') }}</span></div></footer>
</div>
@endsection
