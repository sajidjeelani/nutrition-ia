@props(['title' => null, 'subtitle' => null, 'padding' => 'normal'])
<article {{ $attributes->class(['ui-card', 'ui-card--compact' => $padding === 'compact']) }}>
    @if($title || $subtitle || isset($header))
        <header class="ui-card__header">
            @if($title)<h3 class="ui-card__title">{{ $title }}</h3>@endif
            @if($subtitle)<p class="ui-card__subtitle">{{ $subtitle }}</p>@endif
            @isset($header){{ $header }}@endisset
        </header>
    @endif
    <div class="ui-card__body">{{ $slot }}</div>
    @isset($footer)<footer class="ui-card__footer">{{ $footer }}</footer>@endisset
</article>
