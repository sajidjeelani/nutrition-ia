@extends('layouts.patients')
@section('workspace-title', __('appointments.title'))
@push('styles')
    @vite('resources/css/appointments.css')
@endpush
@section('patient-preview-banner')
@endsection
@section('patient-content')
<div class="appointment-studio" data-appointment-studio>
    <x-ui.breadcrumbs :items="[['label' => __('layouts.nav_dashboard'), 'url' => route('preview.nutritionist', ['locale' => app()->getLocale()])], ['label' => __('appointments.title'), 'url' => route('preview.appointments.index', ['locale' => app()->getLocale()])], ['label' => $pageLabel ?? __('appointments.calendar')]]" />
    @yield('appointment-content')
    <noscript><p class="alert alert-warning">{{ __('appointments.nojs') }}</p></noscript>
</div>
<x-ui.modal id="appointment-notice" :title="__('appointments.notice_title')"><p data-appointment-notice-copy>{{ __('appointments.action_copy') }}</p><x-slot:actions><button class="btn btn-primary" type="button" data-bs-dismiss="modal">{{ __('appointments.close') }}</button></x-slot:actions></x-ui.modal>
<x-ui.modal id="appointment-confirm" :title="__('appointments.notice_title')"><p>{{ __('appointments.action_copy') }}</p><x-slot:actions><button type="button" class="btn btn-primary" data-appointment-confirm>{{ __('appointments.confirm_preview') }}</button></x-slot:actions></x-ui.modal>
<div class="toast-container position-fixed bottom-0 end-0 p-3"><x-ui.toast id="appointment-toast" :title="__('appointments.toast')">{{ __('appointments.toast_copy') }}</x-ui.toast></div>
<script type="application/json" id="appointment-data">{!! json_encode(['records' => \App\Support\AppointmentPreview::clientRecords(), 'labels' => __('appointments'), 'locale' => app()->getLocale(), 'today' => \App\Support\AppointmentPreview::today(), 'initialDate' => config('appointment-preview.initial_date'), 'createUrl' => route('preview.appointments.create', ['locale' => app()->getLocale()])], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection
