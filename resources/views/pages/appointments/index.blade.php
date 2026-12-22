@extends('layouts.appointments')
@section('appointment-content')
<div class="workspace-page-heading"><div><p class="eyebrow">{{ __('appointments.eyebrow') }}</p><h1>{{ __('appointments.title') }}</h1><p>{{ __('appointments.intro') }}</p></div><a class="btn btn-primary" href="{{ route('preview.appointments.create', ['locale' => app()->getLocale()]) }}"><x-ui.icon name="plus" />{{ __('appointments.new') }}</a></div>
<section class="appointment-calendar-panel" data-appointment-calendar aria-label="{{ __('appointments.calendar') }}">
    <div class="appointment-calendar-toolbar"><div class="appointment-date-controls"><button type="button" class="btn btn-outline-primary" data-calendar-today>{{ __('appointments.today') }}</button><div class="appointment-arrows"><button type="button" data-calendar-step="-1" aria-label="{{ __('appointments.previous') }}">‹</button><button type="button" data-calendar-step="1" aria-label="{{ __('appointments.next') }}">›</button></div><h2 data-calendar-heading aria-live="polite"></h2></div><div class="appointment-view-controls" role="group" aria-label="{{ __('appointments.calendar') }}">@foreach(__('appointments.views') as $key => $label)<button type="button" data-calendar-view="{{ $key }}" aria-pressed="{{ $key === 'week' ? 'true' : 'false' }}">{{ $label }}</button>@endforeach</div></div>
    <p class="appointment-calendar-caption">{{ __('appointments.period') }}</p>
    <div data-calendar-grid class="appointment-calendar-grid"></div>
    <div data-calendar-agenda hidden><h3 class="appointment-agenda-heading" data-agenda-heading>{{ __('appointments.mobile_agenda') }}</h3><div data-agenda-items></div></div>
    <section data-calendar-list hidden aria-label="{{ __('appointments.views.list') }}">
        <div class="appointment-filter-grid">
            <x-patients.input id="appointment-search" :label="__('appointments.search')" type="search" data-appointment-filter="query" />
            <x-patients.input id="appointment-filter-date" :label="__('appointments.date')" type="date" data-appointment-filter="date" />
            @foreach(['status' => 'statuses', 'type' => 'types', 'mode' => 'modes'] as $field => $catalog)<x-patients.input :id="'appointment-filter-'.$field" :label="__('appointments.'.$field)" type="select" :options="['' => __('appointments.all')] + __('appointments.'.$catalog)" :data-appointment-filter="$field" />@endforeach
            <x-patients.input id="appointment-sort" :label="__('appointments.sort')" type="select" :options="['asc' => __('appointments.asc'), 'desc' => __('appointments.desc')]" data-appointment-filter="sort" />
        </div>
        <div class="appointment-list-summary"><p data-list-count role="status"></p><button class="btn btn-link" type="button" data-filter-reset>{{ __('appointments.reset') }}</button></div>
        <div class="appointment-table-scroll"><table class="table appointment-table"><caption class="visually-hidden">{{ __('appointments.title') }}</caption><thead><tr>@foreach(['patient','date','time','duration','type','mode','status','open'] as $key)<th scope="col">{{ __('appointments.'.$key) }}</th>@endforeach</tr></thead><tbody data-list-rows></tbody></table></div><div class="appointment-list-cards" data-list-cards></div>
        <div class="appointment-pagination"><button class="btn btn-outline-primary" type="button" data-list-page="-1">{{ __('appointments.previous') }}</button><p data-list-page-label role="status"></p><button class="btn btn-outline-primary" type="button" data-list-page="1">{{ __('appointments.next') }}</button></div>
    </section>
    <p class="appointment-calendar-caption appointment-calendar-legend"><span></span>{{ __('appointments.working') }}</p>
</section>
<noscript>@foreach(\App\Support\AppointmentPreview::records() as $record)<x-appointments.item :appointment="$record" />@endforeach</noscript>
@endsection
