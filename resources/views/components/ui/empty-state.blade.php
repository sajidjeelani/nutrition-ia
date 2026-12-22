@props(['title', 'description', 'icon' => '✳'])
<div {{ $attributes->class(['ui-empty-state']) }}><span class="ui-empty-state__icon" aria-hidden="true">{{ $icon }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p>{{ $slot }}</div>
