<x-ui.card :title="__('patients.appointments_title')">
@if(!$patient['next_appointment'])<p class="form-text">{{ __('patients.not_scheduled') }}</p>@endif
<div class="patient-appointment-list">@foreach(collect(\App\Support\AppointmentPreview::records())->where('patient_id', $patient['id'])->sortByDesc(fn($r) => $r['date'].$r['time']) as $record)
<article><span class="patient-icon-tile"><x-ui.icon name="calendar" /></span><div><h3>{{ __('appointments.types.'.$record['type']) }}</h3><strong><x-patients.date :value="$record['date']" /> · {{ $record['time'] }}</strong><p>{{ __('appointments.modes.'.$record['mode']) }} · {{ __('appointments.minutes', ['count' => $record['duration']]) }}</p></div><x-appointments.status :status="$record['status']" /><a class="btn btn-outline-primary" href="{{ \App\Support\AppointmentPreview::url($record) }}">{{ __('appointments.open') }}</a></article>
@endforeach</div></x-ui.card>
