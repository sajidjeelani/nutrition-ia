@props(['name', 'label', 'type' => 'text', 'value' => null, 'placeholder' => null, 'hint' => null, 'error' => null, 'required' => false, 'disabled' => false, 'autocomplete' => null])
@php($invalid = $error || $errors->has($name))
<div {{ $attributes->class(['mb-3', 'ui-field']) }}><label for="{{ $name }}" class="form-label">{{ $label }} @if($required)<span aria-hidden="true" class="ui-required">*</span><span class="visually-hidden">({{ __('ui.required') }})</span>@endif</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" class="form-control {{ $invalid ? 'is-invalid' : '' }}" value="{{ old($name, $value) }}" placeholder="{{ $placeholder }}" @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif @required($required) @disabled($disabled) @if($hint) aria-describedby="{{ $name }}-hint" @endif @if($invalid) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif {{ $attributes->except(['class']) }}>
    @if($hint)<div class="form-text" id="{{ $name }}-hint">{{ $hint }}</div>@endif
    @if($invalid)<div class="invalid-feedback d-block" id="{{ $name }}-error">{{ $error ?: $errors->first($name) }}</div>@endif
    @isset($after){{ $after }}@endisset
</div>
