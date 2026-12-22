@extends('layouts.appointments', ['pageLabel' => __('appointments.'.$mode)])
@section('appointment-content')
<div class="workspace-page-heading"><div><p class="eyebrow">{{ __('appointments.preview') }}</p><h1>{{ __('appointments.'.$mode) }}</h1><p>{{ __('appointments.form_intro') }}</p></div><a class="btn btn-outline-primary" href="{{ route('preview.appointments.index', ['locale' => app()->getLocale()]) }}">{{ __('appointments.back') }}</a></div>
<div class="appointment-form-layout">
<form data-appointment-form data-fixture="{{ $appointment['id'] ?? '' }}" data-result="{{ __('appointments.'.($mode === 'edit' ? 'updated' : 'created')) }}" novalidate autocomplete="off">
    <fieldset disabled data-appointment-fields><legend class="visually-hidden">{{ __('appointments.'.$mode) }}</legend>
    <x-ui.card :title="__('appointments.patient')"><p class="form-text">{{ __('appointments.required') }}</p><x-patients.input id="appointment-patient-search" :label="__('appointments.search')" type="search" />
    <x-patients.input id="appointment-patient" :label="__('appointments.picker')" type="select" :required="true" :value="$selected" :options="['' => __('appointments.choose')] + collect(config('patient-preview.patients'))->mapWithKeys(fn($p) => [$p['id'] => $p['first_name'].' '.$p['last_name']])->all()" />
    <div class="appointment-patient-context" data-selected-patient aria-live="polite">
    @foreach(config('patient-preview.patients') as $person)<div data-patient-context="{{ $person['id'] }}" @if($selected !== $person['id']) hidden @endif><div class="appointment-context-person"><x-ui.avatar :name="$person['first_name'].' '.$person['last_name']" /><div><strong>{{ $person['first_name'].' '.$person['last_name'] }}</strong><small>{{ $person['email'] }} · {{ $person['phone'] }}</small><a href="{{ route('preview.patients.show', ['locale' => app()->getLocale(), 'patient' => $person['id']]) }}">{{ __('appointments.profile') }}</a></div></div><p>{{ __('appointments.context_notice') }}</p></div>@endforeach
    </div></x-ui.card>
    <x-ui.card :title="__('appointments.information')"><div class="appointment-fields-grid">
    <x-patients.input id="appointment-type" :label="__('appointments.type')" type="select" :options="__('appointments.types')" :value="$appointment['type'] ?? 'followup'" :required="true" />
    <x-patients.input id="appointment-mode" :label="__('appointments.mode')" type="select" :options="__('appointments.modes')" :value="$appointment['mode'] ?? 'inperson'" :required="true" />
    <x-patients.input id="appointment-date" :label="__('appointments.date')" type="date" :value="$date" :required="true" />
    <x-patients.input id="appointment-time" :label="__('appointments.time')" type="time" :value="$time" :required="true" />
    @php($durations = collect(array_unique([30, 45, 60, 90, $appointment['duration'] ?? 45]))->sort()->mapWithKeys(fn($n) => [$n => __('appointments.minutes', ['count' => $n])])->all())
    <x-patients.input id="appointment-duration" :label="__('appointments.duration')" type="select" :options="$durations" :value="$appointment['duration'] ?? 45" :required="true" />
    @php($statuses = array_intersect_key(__('appointments.statuses'), array_flip(['scheduled','to_confirm','confirmed'])))
    @if($appointment && !array_key_exists($appointment['status'], $statuses))@php($statuses[$appointment['status']] = __('appointments.statuses.'.$appointment['status']))@endif
    <x-patients.input id="appointment-status" :label="__('appointments.status')" type="select" :options="$statuses" :value="$appointment['status'] ?? 'scheduled'" />
    </div><p class="form-text">{{ __('appointments.historical_status') }}</p>
    <div class="appointment-slot-feedback" data-slot-feedback role="status"></div>
    <x-patients.input id="appointment-reason" :label="__('appointments.reason')" type="textarea" :value="__('appointments.reason_value')" :required="true" maxlength="500" />
    <x-patients.input id="appointment-notes" :label="__('appointments.notes')" type="textarea" :value="$appointment ? __('appointments.notes_value') : ''" maxlength="1500" />
    <div data-location-field><x-patients.input id="appointment-location" :label="__('appointments.location')" :value="__('appointments.location_value')" /></div><p class="appointment-remote-info" data-remote-info hidden>{{ __('appointments.remote_copy') }}</p>
    </x-ui.card>
    <x-ui.card :title="__('appointments.reminder')"><x-patients.input id="appointment-reminder" :label="__('appointments.reminder')" type="select" :options="__('appointments.reminders')" :value="$appointment['reminder'] ?? 'none'" /><p class="form-text">{{ __('appointments.reminder_copy') }}</p></x-ui.card>
    <div class="appointment-form-submit"><p>{{ __('appointments.form_warning') }}</p><button type="submit" class="btn btn-primary">{{ __('appointments.save_'.$mode) }}</button></div>
    </fieldset>
</form>
<aside class="appointment-availability"><x-ui.card :title="__('appointments.availability')"><x-ui.icon name="calendar" /><p>{{ __('appointments.working') }}</p><ul>@foreach(['available','booked','unavailable','outside'] as $key)<li class="availability-{{ $key }}"><span></span>{{ __('appointments.'.$key) }}</li>@endforeach</ul><p class="form-text">{{ __('appointments.form_warning') }}</p></x-ui.card></aside>
</div>
@endsection
