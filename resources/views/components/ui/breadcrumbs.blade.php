@props(['items' => []])
<nav aria-label="{{ __('ui.breadcrumb_label') }}"><ol {{ $attributes->class(['breadcrumb ui-breadcrumbs']) }}>
    @foreach($items as $item)<li class="breadcrumb-item {{ $loop->last ? 'active' : '' }}" @if($loop->last) aria-current="page" @endif>@if(! $loop->last && !empty($item['url']))<a href="{{ $item['url'] }}">{{ $item['label'] }}</a>@else{{ $item['label'] }}@endif</li>@endforeach
</ol></nav>
