@props(['name' => 'search', 'label', 'placeholder' => null, 'value' => null])
<div {{ $attributes->class(['ui-search']) }}><label class="visually-hidden" for="{{ $name }}">{{ $label }}</label><span class="ui-search__icon" aria-hidden="true">⌕</span><input id="{{ $name }}" class="form-control" type="search" name="{{ $name }}" value="{{ $value }}" placeholder="{{ $placeholder }}"></div>
