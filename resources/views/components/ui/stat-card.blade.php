@props(['label', 'value', 'trend' => null, 'icon' => '✳', 'tone' => 'teal'])
<article {{ $attributes->class(['ui-stat-card', 'ui-stat-card--'.$tone]) }} aria-label="{{ $label }}: {{ $value }}">
    <div class="ui-stat-card__top"><span>{{ $label }}</span><span aria-hidden="true">{{ $icon }}</span></div>
    <div class="ui-stat-card__value">{{ $value }}</div>
    @if($trend)<p class="ui-stat-card__trend">{{ $trend }}</p>@endif
</article>
