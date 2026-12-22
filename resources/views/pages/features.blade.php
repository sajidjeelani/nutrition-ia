@extends('layouts.marketing')
@section('seo-prefix', 'marketing_pages.features')

@section('content')
<x-marketing.page-hero :kicker="__('marketing_pages.features.kicker')" :title="__('marketing_pages.features.title')" :description="__('marketing_pages.features.intro')" secondary-route="marketing.how" :secondary-label="__('marketing_pages.shared.how')"><x-marketing.assistant-preview compact /></x-marketing.page-hero>

<section class="marketing-section marketing-feature-tour" id="consultation-assistant" aria-labelledby="feature-ai-title"><div class="container">
    <x-marketing.section-heading :kicker="__('marketing_pages.features.ai.kicker')" :title="__('marketing_pages.features.ai.title')" :description="__('marketing_pages.features.ai.copy')" id="feature-ai-title" />
    <div class="marketing-tour-grid"><ol class="marketing-workflow marketing-workflow--seven">@foreach(__('marketing_pages.features.ai.steps') as $step)<li><span aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><p>{{ $step }}</p></li>@endforeach</ol><x-marketing.assistant-preview /></div>
</div></section>

@foreach(['patient' => 'patient', 'notes' => 'notes', 'appointments' => 'calendar', 'plans' => 'plan', 'documents' => 'documents'] as $section => $mock)
<section class="marketing-section marketing-feature-detail {{ $loop->odd ? 'marketing-feature-detail--tinted' : '' }}" aria-labelledby="feature-{{ $section }}-title"><div class="container marketing-detail-grid {{ $loop->even ? 'marketing-detail-grid--reverse' : '' }}">
    <div class="marketing-detail-copy"><p class="marketing-eyebrow">{{ __('marketing_pages.features.'.$section.'.kicker') }}</p><h2 id="feature-{{ $section }}-title">{{ __('marketing_pages.features.'.$section.'.title') }}</h2><p>{{ __('marketing_pages.features.'.$section.'.copy') }}</p><ul class="marketing-check-list">@foreach(__('marketing_pages.features.'.$section.'.items') as $item)<li><x-marketing.icon name="check" /><span>{{ $item }}</span></li>@endforeach</ul></div>
    <x-marketing.practice-preview :type="$mock" />
</div></section>
@endforeach

<section class="marketing-section marketing-benefit-summary"><div class="container"><x-marketing.section-heading :title="__('marketing_pages.features.benefits_title')" :description="__('marketing_pages.features.benefits_copy')" /><div class="marketing-value-strip">@foreach(__('marketing_pages.features.benefits') as $benefit)<div><x-marketing.icon :name="['notes', 'users', 'check', 'calendar', 'leaf'][$loop->index]" /><strong>{{ $benefit }}</strong></div>@endforeach</div></div></section>
<x-marketing.cta-banner />
@endsection

