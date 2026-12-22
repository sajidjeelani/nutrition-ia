@props(['plan', 'index' => 0])
<article {{ $attributes->class(['marketing-plan-card', 'marketing-plan-card--practice' => $index === 1]) }}>
    <span class="marketing-icon-tile"><x-marketing.icon :name="$plan['icon']" /></span><h2>{{ $plan['name'] }}</h2><p class="marketing-plan-card__audience">{{ $plan['audience'] }}</p>
    <div class="marketing-plan-card__price">{{ __('marketing_pages.shared.coming') }}</div>
    <ul>@foreach($plan['items'] as $item)<li><x-marketing.icon name="check" />{{ $item }}</li>@endforeach</ul>
    <p class="marketing-plan-card__note">{{ __('marketing_pages.pricing.entitlements') }}</p>
    <a class="btn {{ $index === 1 ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('locale.home', ['locale' => app()->getLocale()]) }}#early-access">{{ __('marketing_pages.shared.info') }} <x-marketing.icon name="arrow" /></a>
</article>

