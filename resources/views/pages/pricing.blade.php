@extends('layouts.marketing')
@section('seo-prefix', 'marketing_pages.pricing')

@section('content')
<x-marketing.page-hero :kicker="__('marketing_pages.pricing.kicker')" :title="__('marketing_pages.pricing.title')" :description="__('marketing_pages.pricing.intro')" secondary-route="marketing.features" :secondary-label="__('marketing_pages.shared.features')" />
<section class="marketing-pricing-plans" aria-labelledby="plan-categories-title"><div class="container">
    <div class="marketing-pricing-notice"><x-marketing.icon name="notes" /><div><h2 id="plan-categories-title">{{ __('marketing_pages.shared.provisional') }}</h2><p>{{ __('marketing_pages.pricing.notice') }}</p></div></div>
    <div class="marketing-plan-grid">@foreach(__('marketing_pages.pricing.plans') as $plan)<x-marketing.pricing-card :plan="$plan" :index="$loop->index" />@endforeach</div>
</div></section>
<section class="marketing-section marketing-comparison" aria-labelledby="comparison-title"><div class="container">
    <x-marketing.section-heading :kicker="__('marketing_pages.pricing.comparison_kicker')" :title="__('marketing_pages.pricing.comparison_title')" :description="__('marketing_pages.pricing.comparison_copy')" id="comparison-title" />
    <p class="marketing-table-hint" id="comparison-hint">{{ __('marketing_pages.shared.comparison_hint') }}</p>
    <div class="marketing-comparison-scroll" role="region" aria-labelledby="comparison-title" aria-describedby="comparison-hint" tabindex="0"><table class="marketing-comparison-table"><caption class="visually-hidden">{{ __('marketing_pages.pricing.comparison_caption') }}</caption><thead><tr><th scope="col">{{ __('marketing_pages.pricing.capability') }}</th>@foreach(__('marketing_pages.pricing.plans') as $plan)<th scope="col">{{ $plan['name'] }}</th>@endforeach</tr></thead><tbody>@foreach(__('marketing_pages.pricing.rows') as $row)<tr><th scope="row">{{ $row }}</th>@foreach(__('marketing_pages.pricing.plans') as $plan)<td>{{ __('marketing_pages.shared.tbc') }}</td>@endforeach</tr>@endforeach</tbody></table></div>
</div></section>
<x-marketing.faq id="pricing-faq" :items="__('marketing_pages.pricing.faq')" />
<x-marketing.cta-banner :title="__('marketing_pages.pricing.cta_title')" :description="__('marketing_pages.pricing.cta_copy')" />
@endsection

