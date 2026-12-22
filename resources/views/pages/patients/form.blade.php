@extends('layouts.patients')
@section('workspace-title', $mode === 'edit' ? __('patients.edit') : __('patients.add'))
@php
    $editing = $mode === 'edit';
    $record = $patient ?? [];
    $fullName = $editing ? $record['first_name'].' '.$record['last_name'] : '';
    $example = fn ($key) => $editing ? __('patients.mock.'.$key) : '';
    $languageOptions = collect(config('localization.supported'))->mapWithKeys(fn ($language, $code) => [$code => $language['label']])->all();
@endphp

@section('patient-content')
<x-ui.breadcrumbs :items="[['label' => __('layouts.nav_dashboard'), 'url' => route('preview.nutritionist', ['locale' => app()->getLocale()])], ['label' => __('patients.title'), 'url' => route('preview.patients.index', ['locale' => app()->getLocale()])], ['label' => $editing ? __('patients.edit') : __('patients.add')]]" />
<div class="workspace-page-heading"><div><p class="eyebrow">{{ __('patients.profile') }}</p><h1>{{ $editing ? __('patients.edit_title', ['name' => $fullName]) : __('patients.add_title') }}</h1><p>{{ __('patients.form_intro') }}</p></div><a class="btn btn-outline-primary" href="{{ route('preview.patients.index', ['locale' => app()->getLocale()]) }}">{{ __('patients.back') }}</a></div>

<form method="get" action="{{ $editing ? route('preview.patients.edit', ['locale' => app()->getLocale(), 'patient' => $record['id']]) : route('preview.patients.create', ['locale' => app()->getLocale()]) }}" data-patient-form novalidate>
    <div class="patient-form-layout">
        <div class="patient-form-main">
            <p class="patient-form-required">{{ __('patients.required_hint') }}</p>
            <div class="alert alert-danger d-none" role="alert" data-patient-form-errors>{{ __('patients.invalid_summary') }}</div>
            {{-- Inputs deliberately have no names. Preview submissions cannot transmit field values. --}}
            <fieldset disabled data-patient-fields>
                <legend class="visually-hidden">{{ $editing ? __('patients.edit') : __('patients.add') }}</legend>
                <x-ui.card :title="__('patients.sections.personal')" :subtitle="__('patients.section_copy.personal')" id="form-personal">
                    <div class="patient-form-grid">
                        <x-patients.input id="patient-first-name" :label="__('patients.fields.first_name')" :value="$record['first_name'] ?? ''" required maxlength="80" autocomplete="off" />
                        <x-patients.input id="patient-last-name" :label="__('patients.fields.last_name')" :value="$record['last_name'] ?? ''" required maxlength="80" autocomplete="off" />
                        <x-patients.input id="patient-birth-date" type="date" :label="__('patients.fields.birth_date')" :value="$record['birth_date'] ?? ''" :max="now()->toDateString()" :error="__('patients.validation.date')" />
                        <x-patients.input id="patient-gender" type="select" :label="__('patients.fields.gender')" :options="['' => __('patients.choose')] + __('patients.gender_options')" />
                        <x-patients.input id="patient-email" type="email" :label="__('patients.fields.email')" :value="$record['email'] ?? ''" required maxlength="150" :error="__('patients.validation.email')" autocomplete="off" inputmode="email" />
                        <x-patients.input id="patient-phone" type="tel" :label="__('patients.fields.phone')" :value="$record['phone'] ?? ''" maxlength="35" autocomplete="off" />
                        <div class="patient-field-wide"><x-patients.input id="patient-address" type="textarea" :label="__('patients.fields.address')" :value="$example('address')" maxlength="500" /></div>
                    </div>
                </x-ui.card>
                <x-ui.card :title="__('patients.sections.nutrition')" :subtitle="__('patients.section_copy.nutrition')" id="form-nutrition">
                    <div class="patient-form-grid">
                        <x-patients.input id="patient-goals" type="textarea" :label="__('patients.fields.goals')" :value="$example('goals')" maxlength="1500" />
                        <x-patients.input id="patient-preferences" type="textarea" :label="__('patients.fields.preferences')" :value="$example('preferences')" maxlength="1500" />
                        <x-patients.input id="patient-allergies" type="textarea" :label="__('patients.fields.allergies')" :value="$example('allergies')" maxlength="1500" />
                        <x-patients.input id="patient-health" type="textarea" :label="__('patients.fields.health')" :value="$example('health')" maxlength="1500" />
                        <div class="patient-field-wide"><x-patients.input id="patient-activity" type="select" :label="__('patients.fields.activity')" :value="$editing ? 'moderate' : ''" :options="['' => __('patients.choose')] + __('patients.activity_options')" /></div>
                        <x-patients.input id="patient-weight" type="number" :label="__('patients.fields.weight')" :value="$record['weight'] ?? ''" min="0.1" step="0.1" :error="__('patients.validation.number')" inputmode="decimal" />
                        <x-patients.input id="patient-height" type="number" :label="__('patients.fields.height')" :value="$record['height'] ?? ''" min="1" step="0.1" :error="__('patients.validation.number')" inputmode="decimal" />
                    </div>
                </x-ui.card>
                <x-ui.card :title="__('patients.sections.additional')" :subtitle="__('patients.section_copy.additional')" id="form-additional">
                    <x-patients.input id="patient-notes" type="textarea" :label="__('patients.fields.notes')" :value="$example('notes')" maxlength="2000" />
                    <x-patients.input id="patient-language" type="select" :label="__('patients.fields.language')" :value="$record['language'] ?? app()->getLocale()" :options="$languageOptions" />
                    <fieldset class="patient-communication"><legend>{{ __('patients.fields.communication') }}</legend><div class="d-flex gap-4 flex-wrap">@foreach(__('patients.communication_options') as $key => $label)<div class="form-check"><input class="form-check-input" type="checkbox" id="patient-communication-{{ $key }}" @checked($editing && $key === 'email')><label class="form-check-label" for="patient-communication-{{ $key }}">{{ $label }}</label></div>@endforeach</div></fieldset>
                </x-ui.card>
            </fieldset>
            <div class="patient-form-actions"><a class="btn btn-outline-primary" href="{{ $editing ? route('preview.patients.show', ['locale' => app()->getLocale(), 'patient' => $record['id']]) : route('preview.patients.index', ['locale' => app()->getLocale()]) }}">{{ __('patients.cancel') }}</a><x-ui.button type="submit" :disabled="true" data-patient-validate><x-ui.icon name="check" />{{ __('patients.validate') }}</x-ui.button></div>
        </div>
        <aside class="patient-form-aside"><x-ui.card :title="__('patients.form_sidebar_title')"><p>{{ __('patients.form_sidebar_copy') }}</p><nav aria-label="{{ __('patients.profile') }}">@foreach(__('patients.sections') as $key => $label)<a href="#form-{{ $key }}"><x-ui.icon :name="$key === 'nutrition' ? 'leaf' : 'file'" />{{ $label }}</a>@endforeach</nav></x-ui.card></aside>
    </div>
</form>
<x-ui.modal id="patient-form-preview" :title="__('patients.validated_title')"><p>{{ __('patients.validated_copy') }}</p><x-slot:actions><x-ui.button variant="outline-primary" data-bs-dismiss="modal">{{ __('patients.return_form') }}</x-ui.button></x-slot:actions></x-ui.modal>
@endsection

