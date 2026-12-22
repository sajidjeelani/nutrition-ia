@extends('layouts.marketing')

@section('content')
<section class="marketing-hero" aria-labelledby="home-title">
    <div class="container">
        <div class="marketing-hero__grid">
            <div class="marketing-hero__copy">
                <p class="marketing-eyebrow"><span></span>{{ __('marketing.hero_kicker') }}</p>
                <h1 id="home-title">{{ __('marketing.hero_title') }} <em>{{ __('marketing.hero_emphasis') }}</em></h1>
                <p class="marketing-lead">{{ __('marketing.hero_copy') }}</p>
                <div class="marketing-actions"><a class="btn btn-primary" href="#early-access">{{ __('marketing.demo') }} <x-marketing.icon name="arrow" /></a><a class="btn btn-outline-primary" href="#features">{{ __('marketing.explore') }}</a></div>
                <p class="marketing-hero__note">{{ __('marketing.hero_note') }}</p>
                <div class="marketing-hero__pills"><span><x-marketing.icon name="spark" />{{ __('marketing.hero_pill_one') }}</span><span><x-marketing.icon name="check" />{{ __('marketing.hero_pill_two') }}</span></div>
            </div>
            <div class="marketing-hero__visual">
                <x-marketing.assistant-preview compact />
                <div class="marketing-review-float"><span class="marketing-icon-tile"><x-marketing.icon name="check" /></span><div><strong>{{ __('marketing.review_status') }}</strong><span>{{ __('marketing.review_copy') }}</span></div></div>
                <div class="marketing-hero__caption"><x-marketing.icon name="leaf" />{{ __('marketing.sample') }}</div>
            </div>
        </div>
    </div>
</section>

<section class="marketing-section marketing-benefits" aria-labelledby="benefits-title">
    <div class="container">
        <div class="marketing-section-heading"><div><p class="marketing-eyebrow">{{ __('marketing.benefits_kicker') }}</p><h2 id="benefits-title">{{ __('marketing.benefits_title') }}</h2></div><p>{{ __('marketing.benefits_intro') }}</p></div>
        <div class="marketing-benefit-grid">@foreach(__('marketing.benefits') as $benefit)<article class="marketing-benefit"><span class="marketing-icon-tile"><x-marketing.icon :name="$benefit['icon']" /></span><h3>{{ $benefit['title'] }}</h3><p>{{ $benefit['copy'] }}</p></article>@endforeach</div>
    </div>
</section>

<section class="marketing-section marketing-ai" id="assistant" aria-labelledby="assistant-title">
    <div class="container marketing-ai__grid">
        <div><p class="marketing-eyebrow">{{ __('marketing.ai_kicker') }}</p><h2 id="assistant-title">{{ __('marketing.ai_title') }}</h2><p class="marketing-section-copy">{{ __('marketing.ai_intro') }}</p>
            <ol class="marketing-workflow">@foreach(__('marketing.workflow') as $step)<li><span aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><div><h3>{{ $step['title'] }}</h3><p>{{ $step['copy'] }}</p></div></li>@endforeach</ol>
        </div>
        <div class="marketing-ai__visual"><x-marketing.assistant-preview /><div class="marketing-ai__boundary"><x-marketing.icon name="check" /><div><strong>{{ __('marketing.ai_boundary') }}</strong><p>{{ __('marketing.ai_boundary_copy') }}</p></div></div></div>
    </div>
</section>

<section class="marketing-section" id="features" aria-labelledby="features-title">
    <div class="container">
        <div class="marketing-section-heading"><div><p class="marketing-eyebrow">{{ __('marketing.features_kicker') }}</p><h2 id="features-title">{{ __('marketing.features_title') }}</h2></div><div><p>{{ __('marketing.features_intro') }}</p><span class="marketing-planned">{{ __('marketing.planned') }}</span></div></div>
        <div class="marketing-feature-grid">@foreach(__('marketing.feature_items') as $feature)<article class="marketing-feature"><x-marketing.icon :name="$feature['icon']" /><h3>{{ $feature['title'] }}</h3><p>{{ $feature['copy'] }}</p></article>@endforeach</div>
    </div>
</section>

<section class="marketing-section marketing-product" id="product-preview" aria-labelledby="product-title">
    <div class="container">
        <div class="marketing-section-heading"><div><p class="marketing-eyebrow">{{ __('marketing.product_kicker') }}</p><h2 id="product-title">{{ __('marketing.product_title') }}</h2></div><p>{{ __('marketing.product_intro') }}</p></div>
        <x-marketing.dashboard-preview />
        <div class="marketing-product__link"><a href="{{ route('preview.nutritionist', ['locale' => app()->getLocale()]) }}">{{ __('marketing.open_preview') }} <x-marketing.icon name="arrow" /></a></div>
    </div>
</section>

<section class="marketing-section" id="how-it-works" aria-labelledby="how-title">
    <div class="container">
        <div class="marketing-centered-heading"><p class="marketing-eyebrow">{{ __('marketing.how_kicker') }}</p><h2 id="how-title">{{ __('marketing.how_title') }}</h2><p>{{ __('marketing.how_intro') }}</p></div>
        <ol class="marketing-start-steps">@foreach(__('marketing.how_steps') as $step)<li><span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><h3>{{ $step['title'] }}</h3><p>{{ $step['copy'] }}</p></li>@endforeach</ol>
        <div class="marketing-pricing" id="pricing"><span class="marketing-icon-tile"><x-marketing.icon name="leaf" /></span><div><h3>{{ __('marketing.pricing_title') }}</h3><p>{{ __('marketing.pricing_copy') }}</p></div><a href="#early-access">{{ __('marketing.pricing_link') }} <x-marketing.icon name="arrow" /></a></div>
    </div>
</section>

<section class="marketing-final-cta" aria-labelledby="cta-title">
    <div class="container"><div class="marketing-final-cta__inner"><div><p class="marketing-eyebrow">{{ __('marketing.cta_kicker') }}</p><h2 id="cta-title">{{ __('marketing.cta_title') }}</h2><p>{{ __('marketing.cta_copy') }}</p></div><a class="btn btn-light" href="#early-access">{{ __('marketing.cta_action') }} <x-marketing.icon name="arrow" /></a><svg class="marketing-cta-leaf" viewBox="0 0 200 200" fill="none" aria-hidden="true"><path d="M90 200V80m0 75C20 155 0 100 0 35c65 0 90 45 90 120Zm0-40C90 40 135 5 200 5c0 80-40 125-110 125" stroke="currentColor" stroke-width="1.5"/></svg></div></div>
</section>
<section class="marketing-availability container" id="early-access" aria-labelledby="availability-title"><span class="marketing-icon-tile"><x-marketing.icon name="calendar" /></span><div><h2 id="availability-title">{{ __('marketing.availability_title') }}</h2><p>{{ __('marketing.availability_copy') }}</p><a href="#product-preview">{{ __('marketing.availability_link') }} <x-marketing.icon name="arrow" /></a></div></section>
@endsection

