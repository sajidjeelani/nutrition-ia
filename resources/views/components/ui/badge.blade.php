@props(['variant' => 'neutral', 'dot' => false])
<span {{ $attributes->class(['ui-badge', 'ui-badge--'.$variant]) }}>
    @if($dot)<span class="ui-badge__dot" aria-hidden="true"></span>@endif{{ $slot }}
</span>
