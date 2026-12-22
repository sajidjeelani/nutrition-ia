@extends('layouts.public')

@section('content')
<div class="container">
    <section class="public-hero section-space" id="public-home" aria-labelledby="public-title">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <p class="eyebrow"><span class="status-dot" aria-hidden="true"></span>{{ __('layouts.public_eyebrow') }}</p>
                <h1 id="public-title">{{ __('layouts.public_hero_title') }} <em>{{ __('layouts.public_hero_emphasis') }}</em></h1>
                <p class="hero-description">{{ __('layouts.public_hero_description') }}</p>
                <div class="d-flex flex-wrap gap-3"><a class="btn btn-primary" href="#public-features">{{ __('layouts.public_cta') }} <span aria-hidden="true">↗</span></a><a class="btn btn-outline-primary" href="#public-contact">{{ __('layouts.public_secondary_cta') }}</a></div>
                <p class="hero-note">{{ __('layouts.preview_disclaimer') }}</p>
            </div>
            <div class="col-lg-5"><x-ui.card title="{{ __('layouts.public_preview_card_title') }}" subtitle="{{ __('layouts.public_preview_card_subtitle') }}"><div class="public-workflow"><span>01</span><div><strong>{{ __('layouts.public_step_one') }}</strong><small>{{ __('layouts.public_step_one_copy') }}</small></div></div><div class="public-workflow"><span>02</span><div><strong>{{ __('layouts.public_step_two') }}</strong><small>{{ __('layouts.public_step_two_copy') }}</small></div></div><div class="public-workflow"><span>03</span><div><strong>{{ __('layouts.public_step_three') }}</strong><small>{{ __('layouts.public_step_three_copy') }}</small></div></div></x-ui.card></div>
        </div>
    </section>
    <section class="preview-section" id="public-features"><div class="section-heading"><div><p class="eyebrow">{{ __('layouts.public_features_kicker') }}</p><h2>{{ __('layouts.public_features_title') }}</h2></div><p>{{ __('layouts.public_features_copy') }}</p></div><div class="preview-cards"><x-ui.card title="{{ __('layouts.public_feature_one') }}"><p>{{ __('layouts.public_feature_one_copy') }}</p><x-ui.badge variant="teal">{{ __('layouts.public_preview_badge') }}</x-ui.badge></x-ui.card><x-ui.card title="{{ __('layouts.public_feature_two') }}"><p>{{ __('layouts.public_feature_two_copy') }}</p><x-ui.badge variant="sand">{{ __('layouts.public_preview_badge') }}</x-ui.badge></x-ui.card><x-ui.card title="{{ __('layouts.public_feature_three') }}"><p>{{ __('layouts.public_feature_three_copy') }}</p><x-ui.badge variant="coral">{{ __('layouts.public_preview_badge') }}</x-ui.badge></x-ui.card></div></section>
    <section class="preview-section" id="public-pricing"><div class="section-heading"><div><p class="eyebrow">{{ __('layouts.public_pricing') }}</p><h2>{{ __('layouts.public_pricing_title') }}</h2></div><p>{{ __('layouts.public_pricing_copy') }}</p></div><x-ui.card title="{{ __('layouts.public_pricing_sample') }}" subtitle="{{ __('layouts.public_pricing_note') }}"><div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3"><div><strong class="public-price">{{ __('layouts.public_price') }}</strong><p class="mb-0 text-secondary">{{ __('layouts.public_price_cadence') }}</p></div><a class="btn btn-outline-primary" href="#register">{{ __('layouts.public_pricing_cta') }}</a></div></x-ui.card></section>
    <section class="preview-section" id="public-contact"><div class="public-contact-card"><div><p class="eyebrow">{{ __('layouts.public_contact') }}</p><h2 id="login">{{ __('layouts.public_contact_title') }}</h2><p>{{ __('layouts.public_contact_copy') }}</p></div><a class="btn btn-primary" href="mailto:bonjour@example.fr" id="register">{{ __('layouts.public_contact_cta') }}</a></div></section>
</div>
@endsection
