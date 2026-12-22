@props(['appointment'])
@php($person = \App\Support\AppointmentPreview::patient($appointment['patient_id']))
<article class="appointment-agenda-item">
    <div class="appointment-agenda-time"><strong>{{ $appointment['time'] }}</strong><small>{{ __('appointments.minutes', ['count' => $appointment['duration']]) }}</small></div>
    <div class="appointment-agenda-person"><x-ui.avatar :name="$person['first_name'].' '.$person['last_name']" size="sm" /><div><a href="{{ \App\Support\AppointmentPreview::url($appointment) }}"><strong>{{ $person['first_name'].' '.$person['last_name'] }}</strong></a><p><x-patients.date :value="$appointment['date']" /> · {{ __('appointments.types.'.$appointment['type']) }}</p><small>{{ __('appointments.modes.'.$appointment['mode']) }} · {{ __('appointments.reason_value') }}</small></div></div>
    <x-appointments.status :status="$appointment['status']" />
    <a class="appointment-open" href="{{ \App\Support\AppointmentPreview::url($appointment) }}" aria-label="{{ __('appointments.open') }} — {{ $person['first_name'].' '.$person['last_name'] }}"><x-ui.icon name="arrow" /></a>
</article>
