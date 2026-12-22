@extends('layouts.preview-shell')
@section('page-title', __('voice_note.title'))
@section('body-class', 'voice-note-page')
@push('styles')
    @vite(['resources/css/voice-note.css', 'resources/js/voice-note.js'])
@endpush
@section('layout')
<header class="voice-note-header"><a href="{{ route('locale.home', ['locale' => app()->getLocale()]) }}" aria-label="{{ __('voice_note.home') }}">@include('partials.brand')</a><x-ui.language-switcher /></header>
<main class="voice-note-container" id="main-content" tabindex="-1" data-practitioner-voice>
    <div class="voice-note-intro"><h1>{{ __('voice_note.title') }}</h1><p>{{ __('voice_note.intro') }}</p></div>
    <section class="voice-note-upload" data-upload-section>
        <form action="{{ route('poc.voice-patient.analyze', ['locale' => app()->getLocale()]) }}" method="POST" enctype="multipart/form-data" novalidate data-voice-upload>
            @csrf
            <fieldset disabled data-voice-fields><legend class="visually-hidden">{{ __('voice_note.title') }}</legend>
                <label class="voice-note-drop" for="voice-audio" data-drop><x-ui.icon name="mic" /><strong>{{ __('voice_note.drop') }}</strong><span>{{ __('voice_note.browse') }}</span><small id="voice-audio-hint">{{ __('voice_note.formats', ['size' => number_format($maxKb / 1024, $maxKb % 1024 ? 1 : 0, app()->getLocale() === 'fr' ? ',' : '.', '')]) }}</small><input type="file" id="voice-audio" name="audio" accept="{{ implode(',', array_map(fn($ext) => '.'.$ext, config('voice-poc.extensions'))) }}" aria-describedby="voice-audio-hint" required></label>
                <div class="voice-note-selected" data-selected hidden><div><strong data-file-name></strong><small data-file-size></small></div><button class="btn btn-outline-primary" type="button" data-remove>{{ __('voice_note.remove') }}</button></div>
                <div class="form-check voice-note-consent"><input class="form-check-input" type="checkbox" name="fictional_consent" value="1" id="voice-consent" required><label class="form-check-label" for="voice-consent">{{ __('voice_note.consent') }}</label></div>
                <button class="btn btn-primary w-100" type="submit" data-analyze><span class="spinner-border spinner-border-sm" aria-hidden="true" data-spinner hidden></span><span data-button-text>{{ __('voice_note.analyze') }}</span></button>
            </fieldset>
        </form>
    </section>
    <p class="alert alert-danger mt-3" role="alert" tabindex="-1" data-error hidden></p>
    <section data-report hidden aria-labelledby="voice-complete">
        <div class="voice-note-report-heading"><h2 id="voice-complete" tabindex="-1">{{ __('voice_note.complete') }}</h2><button class="btn btn-outline-primary" type="button" data-another>{{ __('voice_note.another') }}</button></div>
        <p class="voice-note-review">{{ __('voice_note.review') }}</p><p class="alert alert-warning" data-missing hidden>{{ __('voice_note.missing') }}</p>
        <div class="voice-note-report-grid">
            <section class="voice-note-card"><h3>{{ __('voice_note.patient') }}</h3><div class="voice-note-fields">
                @foreach(['first_name','last_name','age','height_cm','weight_kg'] as $field)
                    <div><label class="form-label" for="note-{{ $field }}">{{ __('voice_note.fields.'.$field) }}</label><input class="form-control" id="note-{{ $field }}" data-field="{{ $field }}" type="{{ in_array($field, ['first_name','last_name']) ? 'text' : 'number' }}" @if(in_array($field, ['height_cm','weight_kg'])) step="any" @endif autocomplete="off" placeholder="{{ __('voice_note.not_detected') }}"></div>
                @endforeach
            </div></section>
            <div class="voice-note-report-reading">
                <section class="voice-note-card"><h3>{{ __('voice_note.transcript') }}</h3><p class="voice-note-transcript" data-transcript></p></section>
                <section class="voice-note-card"><h3>{{ __('voice_note.reported') }}</h3>@foreach(['chief_complaint','symptom_duration'] as $field)<div class="mb-3"><label class="form-label" for="note-{{ $field }}">{{ __('voice_note.fields.'.$field) }}</label><textarea class="form-control" id="note-{{ $field }}" data-field="{{ $field }}" rows="2" autocomplete="off" placeholder="{{ __('voice_note.not_detected') }}"></textarea></div>@endforeach</section>
            </div>
        </div>
    </section>
    <noscript><p class="alert alert-warning">{{ __('voice_note.nojs') }}</p></noscript>
</main>
<script type="application/json" id="voice-note-config">{!! json_encode(['labels' => __('voice_note'), 'locale' => app()->getLocale(), 'maxBytes' => $maxKb * 1024, 'timeoutMs' => (2 * config('voice-poc.timeout') + 60) * 1000, 'extensions' => config('voice-poc.extensions')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection
