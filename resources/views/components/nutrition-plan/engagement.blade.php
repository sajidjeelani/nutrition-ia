@props(['plan' => null, 'patientName' => ''])
<section class="engagement" data-engagement data-engagement-config="{{ json_encode(['labels'=>__('engagement'),'planLabels'=>__('nutrition_plan'),'plan'=>$plan,'patientName'=>$patientName,'preferredLanguage'=>app()->getLocale(),'fixtureEditing'=>$plan!==null], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) }}">
    <div class="engagement-preview-bar"><p>{{ __('engagement.preview_notice') }}</p><button class="btn btn-outline-primary" type="button" data-engagement-summary-toggle>{{ __('engagement.practitioner_view') }}</button></div>
    <button class="btn btn-outline-primary mb-3" type="button" data-engagement-print>{{ __('nutrition_plan.patient_preview.print') }}</button>
    @if($plan)<details class="consultation-panel" data-engagement-fixture-tools><summary>{{ __('health_literacy.fixture_source') }}</summary><p>{{ __('health_literacy.fixture_hint') }}</p><label class="w-100">{{ __('health_literacy.source_preview') }}<textarea class="form-control" rows="3" maxlength="6000" data-engagement-fixture-text>{{ $plan['education_text'] ?? '' }}</textarea></label><button class="btn btn-outline-primary mt-3" type="button" data-engagement-fixture-apply>{{ __('health_literacy.fixture_apply') }}</button></details>@endif
    <div data-engagement-literacy><x-health-literacy.editor /></div>
    <div data-engagement-patient>
        <header class="engagement-welcome"><p class="engagement-eyebrow">{{ __('engagement.title') }}</p><h2 tabindex="-1" data-engagement-heading></h2><p data-engagement-day-notice></p></header>
        <nav class="engagement-nav" aria-label="{{ __('engagement.plan') }}">@foreach(['today','plan','progress'] as $tab)<button type="button" data-engagement-tab="{{ $tab }}" aria-pressed="{{ $tab==='today'?'true':'false' }}">{{ __('engagement.'.$tab) }}</button>@endforeach</nav>
        <div data-engagement-content></div>
        <p class="engagement-feedback" role="status" aria-live="polite" data-engagement-feedback></p>
    </div>
    <section class="engagement-summary" data-engagement-summary hidden><h2 tabindex="-1" data-engagement-summary-heading>{{ __('engagement.summary') }}</h2><p>{{ __('engagement.summary_notice') }}</p><div data-engagement-summary-content></div></section>
    <noscript><p>{{ __('engagement.nojs') }}</p></noscript>
</section>
