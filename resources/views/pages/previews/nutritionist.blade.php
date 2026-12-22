@extends('layouts.nutritionist')
@section('body-class', 'patient-management')
@push('styles')
@vite(['resources/css/patients.css', 'resources/css/appointments.css'])
@endpush

@section('content')
<div class="workspace-page appointment-studio" id="preview-content">
    <x-ui.breadcrumbs :items="[['label' => __('layouts.preview_label')], ['label' => __('layouts.nutritionist_title')]]" />
    <div class="workspace-page-heading"><div><p class="eyebrow">{{ __('layouts.nutritionist_eyebrow') }}</p><h1>{{ __('layouts.welcome_back', ['name' => __('layouts.sample_first_name')]) }}</h1><p>{{ __('layouts.nutritionist_intro') }}</p></div><a class="btn btn-primary" href="{{ route('preview.appointments.create', ['locale' => app()->getLocale()]) }}"><x-ui.icon name="plus" />{{ __('appointments.new') }}</a></div>
    @php
        $today = \App\Support\AppointmentPreview::today();
        $records = collect(\App\Support\AppointmentPreview::records());
        $todayRecords = $records->where('date', $today);
        $upcoming = $records->filter(fn($r) => $r['date'].'T'.$r['time'] >= now('Europe/Paris')->format('Y-m-d\TH:i') && in_array($r['status'], ['scheduled','to_confirm','confirmed']))->take(5);
    @endphp
    <div class="workspace-stats"><x-ui.stat-card :label="__('appointments.patient_count')" :value="count(config('patient-preview.patients'))" :trend="__('appointments.preview')" icon="users"/><x-ui.stat-card :label="__('appointments.today_count')" :value="$todayRecords->count()" :trend="__('appointments.preview')" icon="calendar" tone="navy"/><x-ui.stat-card :label="__('appointments.upcoming')" :value="$records->whereIn('status', ['scheduled','to_confirm','confirmed'])->count()" :trend="__('appointments.preview')" icon="clock" tone="sand"/></div>
    <div class="workspace-content-grid" data-dashboard-appointments>
        <x-ui.card :title="__('appointments.today_list')" :subtitle="__('appointments.disclosure')">@forelse($todayRecords as $record)<x-appointments.item :appointment="$record" />@empty<p>{{ __('appointments.today_empty') }}</p>@endforelse<a href="{{ route('preview.appointments.index', ['locale' => app()->getLocale()]) }}">{{ __('appointments.all_appointments') }}</a></x-ui.card>
        <x-ui.card :title="__('appointments.next_appointment')">@if($upcoming->first())<x-appointments.item :appointment="$upcoming->first()" />@else<p>{{ __('appointments.no_future') }}</p>@endif</x-ui.card>
    </div>
    <div class="mt-4"><x-ui.card :title="__('appointments.upcoming')">@foreach($upcoming as $record)<x-appointments.item :appointment="$record" />@endforeach</x-ui.card></div>
    <div class="workspace-content-grid workspace-content-grid--bottom"><x-ui.card title="{{ __('layouts.progress_title') }}" subtitle="{{ __('layouts.progress_subtitle') }}"><div class="d-flex flex-column gap-4"><x-ui.progress :value="76" :label="__('layouts.progress_plan')"/><x-ui.progress :value="54" :label="__('layouts.progress_notes')" tone="navy"/></div></x-ui.card><x-ui.card title="{{ __('layouts.notice_title') }}"><x-ui.alert variant="info">{{ __('layouts.notice_body') }}</x-ui.alert><p class="preview-footnote">{{ __('layouts.preview_disclaimer') }}</p></x-ui.card></div>
</div>
@endsection
