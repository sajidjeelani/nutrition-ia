@extends('layouts.preview-shell')
@section('page-title', __('poc_voice.title'))
@section('body-class', 'patient-management voice-poc-page')
@push('styles')
    @vite(['resources/css/patients.css', 'resources/css/poc-voice-patient.css', 'resources/js/poc-voice-patient.js'])
@endpush
@section('layout')
<header class="voice-poc-header"><a href="{{ route('locale.home', ['locale' => app()->getLocale()]) }}" aria-label="{{ __('poc_voice.home') }}">@include('partials.brand')</a><x-ui.language-switcher /></header>
<main class="voice-poc-container" id="main-content" tabindex="-1" data-voice-poc>
    <div class="voice-poc-heading"><x-ui.badge variant="navy" dot>{{ __('poc_voice.badge') }}</x-ui.badge><h1>{{ __('poc_voice.title') }}</h1><p>{{ __('poc_voice.intro') }}</p><span class="voice-poc-mode"><x-ui.icon name="spark" />{{ __('poc_voice.real_mode') }}</span></div>
    <ol class="voice-poc-flow" aria-label="{{ __('poc_compare.intro') }}">@foreach(['audio','transcripts','fields','compare'] as $step)<li><span aria-hidden="true">{{ $loop->iteration }}</span>{{ __('poc_compare.flow_'.$step) }}</li>@endforeach</ol>
    <div class="voice-poc-privacy"><x-ui.icon name="file" /><div><strong>{{ __('poc_voice.privacy') }}</strong><p data-transfer-copy>{{ __('poc_compare.transfer') }}</p></div></div>
    <div class="voice-poc-grid">
        <section class="voice-poc-upload"><x-ui.card :title="__('poc_voice.upload_title')">
            <form action="{{ route('poc.voice-patient.process', ['locale' => app()->getLocale()]) }}" method="POST" enctype="multipart/form-data" novalidate data-voice-upload>
                @csrf
                <fieldset disabled data-voice-fields><legend class="visually-hidden">{{ __('poc_voice.upload_title') }}</legend>
                <section class="voice-poc-engine" aria-labelledby="voice-engine-title"><h4 id="voice-engine-title">{{ __('poc_compare.engine') }}</h4><x-ui.badge variant="sand">{{ __('poc_compare.badge') }}</x-ui.badge><p>{{ __('poc_compare.intro') }}</p>
                <div class="form-check"><input class="form-check-input" type="radio" name="engine" value="compare" id="voice-engine-compare" checked><label class="form-check-label" for="voice-engine-compare">{{ __('poc_compare.compare') }}</label></div><ul>@foreach(config('voice-poc.openrouter.models') as $slot => $model)<li>{{ __('poc_compare.model_'.$slot) }} · {{ $model }}</li>@endforeach</ul>
                <div class="form-check"><input class="form-check-input" type="radio" name="engine" value="direct" id="voice-engine-direct"><label class="form-check-label" for="voice-engine-direct">{{ __('poc_compare.direct') }}</label></div></section>
                <label class="voice-poc-drop" data-voice-drop for="voice-audio"><x-ui.icon name="mic" /><strong>{{ __('poc_voice.drop') }}</strong><span>{{ __('poc_voice.browse') }}</span><small id="voice-audio-hint">{{ __('poc_voice.formats', ['size' => number_format($maxKb / 1024, $maxKb % 1024 ? 1 : 0, app()->getLocale() === 'fr' ? ',' : '.', '')]) }}</small><input type="file" id="voice-audio" name="audio" accept="{{ implode(',', array_map(fn($ext) => '.'.$ext, config('voice-poc.extensions'))) }}" aria-describedby="voice-audio-hint" required></label>
                <div class="voice-poc-selected" data-selected-file hidden><div><strong data-file-name></strong><span data-file-size></span></div><button class="btn btn-outline-primary" type="button" data-remove-file>{{ __('poc_voice.remove') }}</button></div>
                <div class="form-check voice-poc-consent"><input class="form-check-input" type="checkbox" name="fictional_consent" value="1" id="voice-consent" required><label class="form-check-label" for="voice-consent">{{ __('poc_compare.consent') }}</label></div>
                <button class="btn btn-primary w-100" type="submit" data-analyze><x-ui.icon name="spark" /><span>{{ __('poc_voice.analyze') }}</span></button>
                </fieldset>
            </form>
        </x-ui.card></section>
        <aside><x-ui.card :title="__('poc_voice.processing')"><div data-waiting hidden role="status"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span><strong>{{ __('poc_compare.waiting') }}</strong><p class="voice-poc-muted">{{ __('poc_compare.waiting_copy') }}</p></div><p class="voice-poc-muted" data-progress-intro>{{ __('poc_compare.waiting_copy') }}</p><ol class="voice-poc-stages" data-stages>@foreach(__('poc_voice.stages') as $key => $label)<li data-stage="{{ $key }}"><span class="voice-poc-stage-marker" aria-hidden="true">{{ $loop->iteration }}</span><span>{{ $label }}</span></li>@endforeach</ol><p data-stage-status class="visually-hidden" role="status" aria-live="polite"></p></x-ui.card></aside>
    </div>
    <section class="voice-poc-empty" data-demo-empty><x-ui.icon name="mic" /><h2>{{ __('poc_compare.empty_title') }}</h2><p>{{ __('poc_compare.empty_copy') }}</p></section>
    <div class="voice-poc-error" role="alert" tabindex="-1" data-voice-error hidden></div>
    <section data-voice-results hidden aria-label="{{ __('poc_voice.extraction') }}">
        <div class="voice-poc-result-heading"><p role="status" data-complete-message></p><button class="btn btn-outline-primary" type="button" data-clear-results>{{ __('poc_voice.clear') }}</button></div>
        <div class="voice-poc-grid"><div class="voice-poc-results-main">
            <x-ui.card :title="__('poc_voice.original')"><dl class="voice-poc-audio-meta"><div><dt>{{ __('poc_voice.filename') }}</dt><dd data-original-name></dd></div><div><dt>{{ __('poc_voice.filesize') }}</dt><dd data-original-size></dd></div></dl></x-ui.card>
            <x-ui.card :title="__('poc_voice.transcript')" :subtitle="__('poc_voice.transcript_copy')"><p class="voice-poc-transcript" data-transcript></p></x-ui.card>
            <div data-extraction-section hidden><x-ui.card :title="__('poc_voice.extraction')" :subtitle="__('poc_voice.extraction_copy')"><pre class="voice-poc-json" data-extraction-json></pre><h4>{{ __('poc_voice.warnings') }}</h4><ul data-extraction-warnings></ul></x-ui.card></div>
            <div data-patient-section hidden><x-ui.card :title="__('poc_voice.form')" :subtitle="__('poc_voice.form_copy')"><div class="voice-poc-patient-fields">@foreach(__('poc_voice.fields') as $field => $label)<div class="patient-field"><label class="form-label" for="poc-{{ $field }}">{{ $label }}</label><input class="form-control" id="poc-{{ $field }}" data-extracted-field="{{ $field }}" type="{{ in_array($field, ['first_name','last_name']) ? 'text' : 'number' }}" @if(in_array($field, ['height_cm','weight_kg'])) step="any" @endif aria-describedby="poc-{{ $field }}-state" autocomplete="off"><p id="poc-{{ $field }}-state" class="voice-poc-field-state" data-field-state="{{ $field }}">{{ __('poc_voice.not_detected') }}</p></div>@endforeach</div></x-ui.card></div>
        </div><aside><x-ui.card :title="__('poc_voice.metrics')"><dl class="voice-poc-metrics">@foreach(['transcription_model','extraction_model','filename','filesize','total_time','transcription_time','extraction_time'] as $key)<div><dt>{{ __('poc_voice.'.$key) }}</dt><dd data-metric="{{ $key }}">—</dd></div>@endforeach</dl></x-ui.card></aside></div>
    </section>
    @include('poc.partials.voice-comparison')
    <noscript><p class="alert alert-warning">{{ __('poc_voice.nojs') }}</p></noscript>
</main>
<script type="application/json" id="voice-poc-config">{!! json_encode(['labels' => __('poc_voice'), 'comparisonLabels' => __('poc_compare'), 'locale' => app()->getLocale(), 'maxBytes' => $maxKb * 1024, 'clientTimeoutMs' => (4 * config('voice-poc.timeout') + 60) * 1000, 'extensions' => config('voice-poc.extensions')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection
