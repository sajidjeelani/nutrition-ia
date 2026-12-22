@props(['title', 'icon' => 'leaf'])
<div {{ $attributes->class(['marketing-product-frame']) }} role="group" aria-label="{{ $title }}">
    <div class="marketing-product-frame__bar"><span><x-marketing.icon :name="$icon" />{{ $title }}</span><span class="marketing-mini-label">{{ __('marketing.sample_short') }}</span></div>
    <div class="marketing-product-frame__body">{{ $slot }}</div>
    <p class="marketing-product-frame__caption">{{ __('marketing_pages.shared.sample') }}</p>
</div>

