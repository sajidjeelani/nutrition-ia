@props(['id' => 'transcript', 'editable' => true])
<section class="consultation-transcript" data-transcript aria-labelledby="{{ $id }}-title" data-original="{{ __('consultations.original') }}" data-edited="{{ __('consultations.edited') }}">
    <header><div><p class="consultation-overline">{{ __('consultations.source') }}</p><h2 id="{{ $id }}-title">{{ __('consultations.transcript') }}</h2></div><x-ui.icon name="notes" /></header>
    <p class="consultation-caption">{{ __('consultations.transcript_copy') }}</p>
    <label class="form-label" for="{{ $id }}-search">{{ __('consultations.transcript_search') }}</label><input class="form-control" id="{{ $id }}-search" type="search" data-transcript-search autocomplete="off">
    @if($editable)<div class="consultation-transcript-tools"><label for="{{ $id }}-state">{{ __('consultations.transcript_state') }}</label><select id="{{ $id }}-state" class="form-select" data-transcript-state>@foreach(__('consultations.transcript_states') as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select><button type="button" class="btn btn-link" data-transcript-reset disabled>{{ __('consultations.restore') }}</button></div>@endif
    <div data-transcript-processing class="d-none py-4" role="status"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span> {{ __('consultations.processing') }}</div>
    <p data-transcript-empty class="d-none py-4" role="status">{{ __('consultations.transcript_empty') }}</p>
    <div class="consultation-segments" data-transcript-segments>
    @foreach(__('consultations.segments') as $index => $segment)
        <article data-segment><div class="consultation-speaker"><span class="consultation-speaker-dot {{ $segment['speaker'] === 'patient' ? 'is-patient' : '' }}" aria-hidden="true"></span><strong>{{ __('consultations.speaker.'.$segment['speaker']) }}</strong><span>{{ $segment['time'] }}</span></div><mark>{{ $segment['topic'] }}</mark><p data-segment-original>{{ $segment['text'] }}</p>
        @if($editable)<label class="form-label" for="{{ $id }}-edit-{{ $index }}">{{ __('consultations.edit_transcript') }}</label><textarea id="{{ $id }}-edit-{{ $index }}" class="form-control" rows="3" data-segment-edit spellcheck="false">{{ $segment['text'] }}</textarea><small data-segment-status>{{ __('consultations.original') }}</small>@endif</article>
    @endforeach
    </div>
</section>
