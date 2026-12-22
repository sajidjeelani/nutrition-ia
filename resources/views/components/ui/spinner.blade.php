@props(['label' => null, 'size' => ''])
<span {{ $attributes->class(['spinner-border', 'spinner-border-sm' => $size === 'small', 'ui-spinner']) }} role="status"><span class="visually-hidden">{{ $label ?? __('ui.loading') }}</span></span>
