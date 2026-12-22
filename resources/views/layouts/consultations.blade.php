@extends('layouts.patients')
@section('workspace-title', __('consultations.title'))
@push('styles')
    @vite(['resources/css/consultations.css','resources/css/patient-engagement.css'])
@endpush
@section('patient-preview-banner')
@endsection
@section('patient-content')
<div class="consultation-studio" data-consultation-studio>
    @hasSection('consultation-breadcrumbs') @yield('consultation-breadcrumbs') @else
    <x-ui.breadcrumbs :items="[['label' => __('layouts.nav_dashboard'), 'url' => route('preview.nutritionist', ['locale' => app()->getLocale()])], ['label' => __('consultations.title'), 'url' => route('preview.consultations.index', ['locale' => app()->getLocale()])], ['label' => $pageLabel ?? __('consultations.preview')]]" />
    @endif
    @yield('consultation-content')
    <p class="consultation-retention">{{ __('consultations.retention') }}</p>
    <noscript><p class="alert alert-warning">{{ __('consultations.nojs') }}</p></noscript>
</div>
<x-ui.modal id="consultation-notice" :title="__('consultations.approval_title')"><p>{{ __('consultations.approval_copy') }}</p><x-slot:actions><button class="btn btn-primary" type="button" data-bs-dismiss="modal">{{ __('consultations.close') }}</button></x-slot:actions></x-ui.modal>
<div class="toast-container position-fixed bottom-0 end-0 p-3"><x-ui.toast id="consultation-toast" :title="__('consultations.toast')"><span>{{ __('consultations.toast_copy') }}</span></x-ui.toast></div>
@endsection
