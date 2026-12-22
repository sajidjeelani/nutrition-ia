@extends('layouts.nutritionist')
@section('body-class', 'patient-management')
@push('styles')
    <link rel="preload" href="{{ Vite::asset('resources/fonts/inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ Vite::asset('resources/fonts/plus-jakarta-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite('resources/css/patients.css')
@endpush

@section('content')
<div class="patient-workspace workspace-page" id="preview-content">
    @section('patient-preview-banner')
    @show
    @yield('patient-content')
</div>
<x-ui.modal id="patient-preview-modal" :title="__('patients.modal_title')" data-action-title="{{ __('patients.modal_title') }}" data-action-copy="{{ __('patients.modal_copy') }}" data-note-title="{{ __('patients.modal_note_title') }}" data-note-copy="{{ __('patients.modal_note_copy') }}" data-document-title="{{ __('patients.modal_document_title') }}" data-document-copy="{{ __('patients.modal_document_copy') }}">
    <p data-patient-modal-copy class="mb-0">{{ __('patients.modal_copy') }}</p>
    <x-slot:actions><x-ui.button variant="outline-primary" data-bs-dismiss="modal">{{ __('patients.close') }}</x-ui.button></x-slot:actions>
</x-ui.modal>
<div class="toast-container position-fixed bottom-0 end-0 p-3"><x-ui.toast id="patient-ui-toast" :title="__('patients.toast_title')" variant="info"><span data-patient-toast-copy>{{ __('patients.toast_copy') }}</span></x-ui.toast></div>
<noscript><div class="patient-noscript">{{ __('patients.noscript') }}</div></noscript>
@endsection

