@props(['id', 'label', 'type' => 'text', 'value' => '', 'required' => false, 'options' => [], 'error' => null, 'hint' => null])
<div class="patient-field"><label class="form-label" for="{{ $id }}">{{ $label }} @if($required)<span aria-hidden="true" class="ui-required">*</span><span class="visually-hidden">{{ __('ui.required') }}</span>@endif</label>
    @if($type === 'select')
        <select id="{{ $id }}" {{ $attributes->class(['form-select']) }} @required($required)>@foreach($options as $key => $text)<option value="{{ $key }}" @selected((string)$value === (string)$key)>{{ $text }}</option>@endforeach</select>
    @elseif($type === 'textarea')
        <textarea id="{{ $id }}" rows="3" {{ $attributes->class(['form-control']) }} @required($required)>{{ $value }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" value="{{ $value }}" {{ $attributes->class(['form-control']) }} @required($required)>
    @endif
    <div class="invalid-feedback" id="{{ $id }}-error">{{ $error ?? __('patients.validation.required') }}</div>
    @if($hint)<p class="form-text mb-0" id="{{ $id }}-hint">{{ $hint }}</p>@endif
</div>

