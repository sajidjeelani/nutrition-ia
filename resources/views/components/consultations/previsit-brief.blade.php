@props(['brief','patient'])
<section class="previsit-brief" data-previsit-brief data-previsit-identity-label="{{ __('previsit.identity_context') }}" data-previsit-patient="{{ $patient['id'] }}" data-previsit-sections="{{ json_encode($brief['sections'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR) }}" data-previsit-labels="{{ json_encode(collect(\App\Services\Consultations\PreVisitBriefService::SECTIONS)->mapWithKeys(fn($key)=>[$key=>__('previsit.'.$key)]),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR) }}" hidden>
    <div class="previsit-identity"><x-ui.avatar :name="$patient['first_name'].' '.$patient['last_name']"/><div><h2>{{ $patient['first_name'].' '.$patient['last_name'] }}</h2><p>{{ __('previsit.last_visit') }}: <x-patients.date :value="$brief['previous_visit']" /></p></div></div>
    <p class="consultation-draft-alert">{{ __('previsit.fixture_notice') }}</p>
    @if(!$brief['previous_visit'])<p class="consultation-panel">{{ __('previsit.no_history') }}</p>@else
    <div class="previsit-grid">
        <section class="consultation-panel"><h3>{{ __('previsit.since') }}</h3><p>{{ $brief['sections']['previous_consultation'][0]['value'] }}</p><dl class="previsit-counts">@foreach(['recorded','completed','partial','skipped'] as $key)<div><dt>{{ __('previsit.'.$key) }}</dt><dd>{{ $brief['counts'][$key] }}</dd></div>@endforeach</dl></section>
        @foreach(['previous_plan','open_goals','measurements','checkins','comments','follow_up'] as $key)
        <section class="consultation-panel"><h3>{{ __('previsit.'.$key) }}</h3><p class="previsit-source">{{ __('previsit.source') }}: {{ __('previsit.history_sources.'.$key) }}</p><ul class="previsit-items">@foreach($brief['sections'][$key] as $entry)<li>@if($entry['date'])<small><x-patients.date :value="$entry['date']" /></small>@endif @if($key==='measurements')<span>{{ __('previsit.previous_weight') }}: </span>@endif<span>{{ $entry['value'] }}</span>@if(isset($entry['status']))<small>{{ __('previsit.patient_status') }}: {{ $entry['status'] }}</small>@endif</li>@endforeach</ul></section>
        @endforeach
        <section class="consultation-panel"><h3>{{ __('previsit.review_today') }}</h3><ul class="previsit-items">@foreach($brief['review_today'] as $entry)<li>{{ $entry['value'] }}</li>@endforeach</ul></section>
    </div>
    <fieldset class="consultation-panel previsit-selection"><legend>{{ __('previsit.select_context') }}</legend><p>{{ __('previsit.selection_hint') }}</p><div class="previsit-selection-grid">@foreach($brief['sections'] as $key=>$entries)@if(count($entries))<label for="previsit-{{ $patient['id'] }}-{{ $key }}"><input class="form-check-input" type="checkbox" id="previsit-{{ $patient['id'] }}-{{ $key }}" data-previsit-key="{{ $key }}" checked> {{ __('previsit.'.$key) }}</label>@endif @endforeach</div></fieldset>
    @endif
</section>
