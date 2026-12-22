@extends('clinical.layout')
@push('styles')@vite('resources/css/consultations.css')@endpush
@section('clinical-content')
@php($authorized = app(\App\Services\Clinical\RecordingConsent::class)->allowed($record))
@php($routeParams = ['locale' => app()->getLocale(), 'consultation' => $record])
<div class="workspace-page-heading">
    <div><p class="eyebrow mb-2">{{ __('consultations.workspace') }}</p><h1>{{ $record->patient->full_name }}</h1></div>
    <a class="btn btn-outline-primary" href="{{ route('clinical.consultations.show', $routeParams) }}">{{ __('clinical.saved_record') }}</a>
</div>
<div class="stored-scribe" data-stored-scribe data-recording-authorized="{{ $authorized ? '1' : '0' }}"
    data-note-url="{{ route('clinical.consultations.note.generate', $routeParams) }}"
    data-note-save-url="{{ route('clinical.consultations.note.save', $routeParams) }}"
    data-check-url="{{ route('clinical.consultations.recording-authorisation', $routeParams) }}"
    data-transcribe-url="{{ route('clinical.consultations.transcribe', $routeParams) }}"
    data-save-url="{{ route('clinical.consultations.save', $routeParams) }}"
    data-config="{{ json_encode([
        'labels' => __('stored_scribe'), 'states' => __('scribe.states'), 'errors' => __('scribe.errors'),
        'maxBytes' => \App\Http\Controllers\Poc\VoicePatientExtractionController::maxUploadKb() * 1024,
        'maxSeconds' => config('voice-poc.max_recording_seconds'), 'extensions' => config('voice-poc.extensions'),
        'timeoutMs' => (config('voice-poc.timeout') + 30) * 1000,
    ], JSON_UNESCAPED_UNICODE) }}">
    <section class="stored-scribe-card" aria-labelledby="stored-recording-heading">
        <div>
            <h2 class="h5 mb-1" id="stored-recording-heading">{{ __('stored_scribe.recording') }}</h2>
            <p class="small text-secondary mb-0" data-recording-status role="status">{{ __('scribe.states.ready') }}</p>
        </div>
        <div class="stored-scribe-processing" data-transcription-progress role="status" aria-live="polite" hidden>
            <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
            <div>
                <strong data-transcription-progress-label>{{ __('stored_scribe.transcribing') }}</strong>
                <p class="mb-0">{{ __('stored_scribe.transcribing_hint') }}</p>
            </div>
        </div>
        <div class="stored-scribe-meter">
            <span data-recording-time class="stored-scribe-time">00:00</span>
            <meter data-recording-level class="scribe-audio-level" min="0" max="1" value="0" aria-label="{{ __('scribe.level') }}"></meter>
        </div>
        <div class="stored-scribe-actions">
            @foreach(['start' => 'primary', 'pause' => 'outline-primary', 'resume' => 'outline-primary', 'stop' => 'danger'] as $action => $variant)
                <button class="btn btn-{{ $variant }}" type="button" data-recording-action="{{ $action }}" @if($action !== 'start') hidden @else disabled @endif>{{ __('scribe.'.$action) }}</button>
            @endforeach
            <button class="btn btn-outline-primary" type="button" data-recording-upload disabled>{{ __('stored_scribe.upload') }}</button>
            <input type="file" data-recording-file hidden accept="{{ implode(',', array_map(fn ($ext) => '.'.$ext, config('voice-poc.extensions'))) }}">
        </div>
        <div class="stored-scribe-authorization">
            <form method="post" data-recording-authorization="obtain" action="{{ route('clinical.consultations.consent', $routeParams) }}" @if($authorized) hidden @endif>
                @csrf
                <input type="hidden" name="action" value="obtain">
                <p class="small text-secondary mb-1">{{ __('stored_scribe.permission_hint') }}</p>
                <button class="btn btn-sm btn-outline-primary" type="submit" name="acknowledgement" value="1">{{ __('stored_scribe.permission_obtained') }}</button>
            </form>
            <form method="post" data-recording-authorization="withdraw" action="{{ route('clinical.consultations.consent', $routeParams) }}" @unless($authorized) hidden @endunless>
                @csrf
                <input type="hidden" name="action" value="withdraw">
                <button class="btn btn-sm btn-link px-0" type="submit">{{ __('stored_scribe.withdraw') }}</button>
            </form>
        </div>
        <p class="small text-danger mb-0" data-recording-error role="alert" hidden></p>
        <div class="stored-scribe-playback" data-recording-playback hidden>
            <audio controls preload="none" data-recording-audio aria-label="{{ __('stored_scribe.recording') }}"></audio>
            <div class="stored-scribe-actions">
                <button class="btn btn-sm btn-outline-primary" type="button" data-recording-retry hidden>{{ __('stored_scribe.retry') }}</button>
                <button class="btn btn-sm btn-outline-secondary" type="button" data-recording-discard>{{ __('stored_scribe.discard_audio') }}</button>
            </div>
        </div>
    </section>
    <section class="stored-scribe-card" data-clinical-persistence aria-labelledby="stored-transcript-heading">
        <div>
            <label class="h5 mb-1" id="stored-transcript-heading" for="stored-transcript">{{ __('scribe.transcript') }}</label>
            <p class="small text-secondary mb-0" id="stored-transcript-hint">{{ __('stored_scribe.transcript_hint') }}</p>
        </div>
        <textarea class="form-control stored-scribe-transcript" id="stored-transcript" data-stored-transcript
            rows="13" maxlength="50000" aria-describedby="stored-transcript-hint" placeholder="{{ __('stored_scribe.placeholder') }}">
{{ $record->transcript?->content }}</textarea>
        <div class="stored-scribe-actions">
            <button class="btn btn-primary" type="button" data-clinical-save disabled>{{ __('stored_scribe.save') }}</button>
            <p class="small text-secondary mb-0" data-clinical-status role="status"></p>
        </div>
        @unless($record->patient->archived_at)
            <section class="stored-scribe-authorization" aria-labelledby="stored-scribe-next">
                <h3 class="h6" id="stored-scribe-next">{{ __('stored_scribe.next') }}</h3>
                <p class="small text-secondary">{{ __('stored_scribe.next_hint') }}</p>
                <div class="stored-scribe-actions">
                    @if($canDraftNote)
                        <button type="button" class="btn btn-outline-primary" data-generate-note disabled>{{ __('stored_scribe.generate_note') }}</button>
                    @endif
                    <form method="post" action="{{ route('clinical.plans.transcript.generate', $routeParams) }}" data-generate-plan>
                        @csrf
                        <input type="hidden" name="transcript_revision" value="{{ hash('sha256', $record->transcript?->content ?? '') }}">
                        <button type="submit" class="btn btn-outline-primary" disabled>{{ __('stored_scribe.generate_plan') }}</button>
                    </form>
                </div>
                @if(session('scribe_plan_error'))
                    <p class="mt-2 mb-0 text-danger" role="alert">{{ session('scribe_plan_error') }}</p>
                @endif
                @if($canDraftNote)
                    <p class="small mb-0 mt-2" data-note-status role="status"></p>
                    <div class="mt-3" data-note-panel hidden>
                        <label class="form-label" for="stored-note">{{ __('stored_scribe.note') }}</label>
                        <textarea class="form-control mb-3" id="stored-note" data-note-editor rows="9" maxlength="6000"></textarea>
                        <div class="stored-scribe-actions">
                            <button type="button" class="btn btn-primary" data-save-note disabled>{{ __('stored_scribe.save_note') }}</button>
                            <button type="button" class="btn btn-link" data-discard-note>{{ __('stored_scribe.discard_note') }}</button>
                        </div>
                    </div>
                @endif
            </section>
        @endunless
    </section>
</div>
@if($record->saved_at)
    <div class="d-flex flex-wrap gap-2 mt-4">
        <a class="btn btn-outline-primary" href="{{ route('clinical.plans.index', $routeParams) }}">{{ __('stored_plan.title') }}</a>
        <a class="btn btn-outline-primary" href="{{ route('clinical.documents.index', $routeParams) }}">{{ __('clinical_documents.title') }}</a>
    </div>
@endif
@endsection
