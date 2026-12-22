@props(['label', 'id'])
<div {{ $attributes->class(['dropdown ui-dropdown']) }}><button class="btn btn-outline-primary dropdown-toggle" type="button" id="{{ $id }}" data-bs-toggle="dropdown" aria-expanded="false">{{ $label }}<x-ui.icon name="chevron-down" class="ui-dropdown__chevron" /></button><ul class="dropdown-menu" aria-labelledby="{{ $id }}">{{ $slot }}</ul></div>
