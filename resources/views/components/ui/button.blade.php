@props(['variant' => 'primary', 'size' => null, 'type' => 'button', 'disabled' => false])
<button type="{{ $type }}" {{ $attributes->class(['btn', 'btn-'.$variant, 'btn-'.$size => $size, 'ui-button']) }} @disabled($disabled)>{{ $slot }}</button>
