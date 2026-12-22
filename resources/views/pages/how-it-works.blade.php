@extends('layouts.marketing')
@section('seo-prefix', 'marketing_pages.how')

@section('content')
<x-marketing.page-hero :kicker="__('marketing_pages.how.kicker')" :title="__('marketing_pages.how.title')" :description="__('marketing_pages.how.intro')" secondary-route="marketing.features" :secondary-label="__('marketing_pages.shared.features')" />
<section class="marketing-journey-intro"><div class="container"><h2>{{ __('marketing_pages.how.flow_title') }}</h2><x-marketing.processing-flow /></div></section>

<div class="container marketing-journey">
    <nav class="marketing-journey-nav" aria-label="{{ __('marketing.how') }}">@foreach(__('marketing_pages.how.steps') as $step)<a href="#journey-step-{{ $loop->iteration }}"><span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>{{ $step['title'] }}</a>@endforeach</nav>
    <div class="marketing-journey-content">@foreach(__('marketing_pages.how.steps') as $step)
        <section class="marketing-journey-step" id="journey-step-{{ $loop->iteration }}" aria-labelledby="journey-title-{{ $loop->iteration }}">
            <div class="marketing-journey-step__heading"><span>{{ __('marketing_pages.shared.step') }} {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><h2 id="journey-title-{{ $loop->iteration }}">{{ $step['title'] }}</h2><p>{{ $step['copy'] }}</p></div>
            <ul class="marketing-check-list">@foreach($step['items'] as $item)<li><x-marketing.icon name="check" /><span>{{ $item }}</span></li>@endforeach</ul>
            @if($step['mock'] === 'consultation')<x-marketing.assistant-preview compact />@else<x-marketing.practice-preview :type="$step['mock']" />@endif
        </section>
    @endforeach</div>
</div>
<x-marketing.faq id="journey-faq" :items="__('marketing_pages.how.faq')" />
<x-marketing.cta-banner />
@endsection

