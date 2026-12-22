@props(['value' => null, 'time' => false, 'fallback' => 'patients.not_scheduled'])
@if($value)
    @php($date = \Carbon\CarbonImmutable::parse($value)->locale(app()->getLocale()))
    <time datetime="{{ $date->toIso8601String() }}">{{ $date->translatedFormat(__($time ? 'patients.date_time_format' : 'patients.date_format')) }}</time>
@else
    <span>{{ __($fallback) }}</span>
@endif

