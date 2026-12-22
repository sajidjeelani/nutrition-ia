@extends('layouts.app')

@section('content')
@php
    $base = route('ui-kit', ['locale' => app()->getLocale()]);
    $breadcrumbs = [
        ['label' => __('ui.breadcrumb_home'), 'url' => $base],
        ['label' => __('ui.breadcrumb_library'), 'url' => $base.'#components-kit'],
        ['label' => __('ui.breadcrumb_current')],
    ];
    $statusOptions = ['active' => __('ui.status_active'), 'pending' => __('ui.status_pending')];
    $specialties = ['nutrition' => __('ui.specialty_nutrition'), 'wellness' => __('ui.specialty_wellness')];
    $activities = [
        ['title' => __('ui.activity_consultation'), 'time' => __('ui.time_today'), 'body' => __('ui.activity_consultation_body'), 'tone' => 'teal'],
        ['title' => __('ui.activity_plan'), 'time' => __('ui.time_yesterday'), 'body' => __('ui.activity_plan_body'), 'tone' => 'navy'],
        ['title' => __('ui.activity_followup'), 'time' => __('ui.time_last_week'), 'body' => __('ui.activity_followup_body'), 'tone' => 'sand'],
    ];
    $faq = [
        ['title' => __('ui.accordion_one_title'), 'body' => __('ui.accordion_one_body'), 'open' => true],
        ['title' => __('ui.accordion_two_title'), 'body' => __('ui.accordion_two_body')],
        ['title' => __('ui.accordion_three_title'), 'body' => __('ui.accordion_three_body')],
    ];
@endphp
<div class="container ui-kit-shell">
    <x-ui.breadcrumbs :items="$breadcrumbs" />
    <section class="kit-hero section-space" aria-labelledby="hero-title">
        <div class="row align-items-end g-4"><div class="col-lg-8"><p class="eyebrow"><span class="status-dot" aria-hidden="true"></span>{{ __('ui.kit_eyebrow') }}</p><h1 id="hero-title">{{ __('ui.kit_title') }} <em>{{ __('ui.kit_emphasis') }}</em></h1><p class="hero-description">{{ __('ui.kit_description') }}</p></div><div class="col-lg-4 text-lg-end"><x-ui.badge variant="teal" dot>{{ __('ui.kit_version') }}</x-ui.badge></div></div>
    </section>

    <section class="kit-section" id="navigation-kit" aria-labelledby="navigation-title">
        <div class="section-heading"><div><p class="eyebrow">{{ __('ui.section_01') }}</p><h2 id="navigation-title">{{ __('ui.navigation_title') }}</h2></div><p>{{ __('ui.navigation_description') }}</p></div>
        <x-ui.card title="{{ __('ui.breadcrumb_title') }}" subtitle="{{ __('ui.breadcrumb_description') }}"><x-ui.breadcrumbs :items="$breadcrumbs" /></x-ui.card>
        <div class="kit-grid kit-grid--two mt-4">
            <x-ui.card title="{{ __('ui.dropdown_title') }}" subtitle="{{ __('ui.dropdown_description') }}"><x-ui.dropdown id="specimen-menu" :label="__('ui.dropdown_open')"><li><a class="dropdown-item" href="#components-kit">{{ __('ui.dropdown_item_profile') }}</a></li><li><a class="dropdown-item" href="#forms-kit">{{ __('ui.dropdown_item_preferences') }}</a></li><li><hr class="dropdown-divider"></li><li><a class="dropdown-item" href="#data-kit">{{ __('ui.dropdown_item_help') }}</a></li></x-ui.dropdown></x-ui.card>
            <x-ui.card title="{{ __('ui.language') }}" subtitle="{{ __('ui.language_description') }}"><div class="d-flex align-items-center gap-3"><span class="small text-secondary">{{ __('ui.current_language') }}</span><div class="language-switch" role="group" aria-label="{{ __('ui.language') }}">@foreach(config('localization.supported') as $code => $language)<a href="{{ \App\Support\LocaleUrl::for(request(), $code) }}" lang="{{ $code }}" hreflang="{{ $code }}" @if(app()->getLocale() === $code) aria-current="true" @endif>{{ $language['short'] }}</a>@endforeach</div></div></x-ui.card>
        </div>
    </section>

    <section class="kit-section" id="components-kit" aria-labelledby="components-title">
        <div class="section-heading"><div><p class="eyebrow">{{ __('ui.section_02') }}</p><h2 id="components-title">{{ __('ui.components_title') }}</h2></div><p>{{ __('ui.components_description') }}</p></div>
        <div class="kit-grid kit-grid--four mb-4">
            <x-ui.stat-card :label="__('ui.stat_patients')" value="128" :trend="__('ui.stat_trend_up')" icon="↗" />
            <x-ui.stat-card :label="__('ui.stat_sessions')" value="24" :trend="__('ui.stat_trend_week')" icon="◷" tone="navy" />
            <x-ui.stat-card :label="__('ui.stat_progress')" value="82%" :trend="__('ui.stat_trend_target')" icon="◎" tone="sand" />
            <x-ui.stat-card :label="__('ui.stat_followups')" value="06" :trend="__('ui.stat_trend_pending')" icon="↻" tone="coral" />
        </div>
        <div class="kit-grid kit-grid--two">
            <x-ui.card title="{{ __('ui.button_title') }}" subtitle="{{ __('ui.button_description') }}"><div class="d-flex flex-wrap gap-2"><x-ui.button>{{ __('ui.button_primary') }}</x-ui.button><x-ui.button variant="secondary">{{ __('ui.button_secondary') }}</x-ui.button><x-ui.button variant="outline-primary">{{ __('ui.button_outline') }}</x-ui.button><x-ui.button variant="danger">{{ __('ui.button_danger') }}</x-ui.button><x-ui.button disabled>{{ __('ui.button_disabled') }}</x-ui.button></div></x-ui.card>
            <x-ui.card title="{{ __('ui.badge_title') }}" subtitle="{{ __('ui.badge_description') }}"><div class="d-flex flex-wrap gap-2 align-items-center"><x-ui.badge variant="teal" dot>{{ __('ui.status_active') }}</x-ui.badge><x-ui.badge variant="sand" dot>{{ __('ui.status_pending') }}</x-ui.badge><x-ui.badge variant="coral" dot>{{ __('ui.status_attention') }}</x-ui.badge><x-ui.badge>{{ __('ui.status_neutral') }}</x-ui.badge></div><div class="d-flex gap-2 align-items-center mt-4"><x-ui.avatar name="Camille Bernard" tone="teal"/><x-ui.avatar name="Nora Petit" tone="sand"/><x-ui.avatar name="Alex Moreau" tone="coral"/><span class="small text-secondary ms-2">{{ __('ui.avatar_caption') }}</span></div></x-ui.card>
        </div>
        <div class="kit-grid kit-grid--two mt-4">
            <x-ui.card title="{{ __('ui.alert_title') }}" subtitle="{{ __('ui.alert_description') }}"><x-ui.alert variant="success" title="{{ __('ui.alert_success_title') }}">{{ __('ui.alert_success_body') }}</x-ui.alert><x-ui.alert variant="warning" dismissible title="{{ __('ui.alert_warning_title') }}">{{ __('ui.alert_warning_body') }}</x-ui.alert><x-ui.alert variant="danger" dismissible>{{ __('ui.alert_error_body') }}</x-ui.alert></x-ui.card>
            <x-ui.card title="{{ __('ui.toast_title') }}" subtitle="{{ __('ui.toast_description') }}"><x-ui.button variant="outline-primary" data-toast-trigger="kit-toast">{{ __('ui.toast_trigger') }}</x-ui.button><div class="toast-container position-fixed bottom-0 end-0 p-3" aria-live="polite" aria-atomic="true"><x-ui.toast id="kit-toast" :title="__('ui.toast_ready')">{{ __('ui.toast_body') }}</x-ui.toast></div><p class="small text-secondary mt-3">{{ __('ui.toast_hint') }}</p></x-ui.card>
        </div>
        <div class="kit-grid kit-grid--two mt-4">
            <x-ui.card title="{{ __('ui.modal_title') }}" subtitle="{{ __('ui.modal_description') }}"><x-ui.button variant="danger" data-bs-toggle="modal" data-bs-target="#confirm-modal">{{ __('ui.modal_trigger') }}</x-ui.button><p id="modal-result" class="small text-secondary mt-3 mb-0" aria-live="polite"></p></x-ui.card>
            <x-ui.card title="{{ __('ui.spinner_title') }}" subtitle="{{ __('ui.spinner_description') }}"><div class="d-flex gap-4 align-items-center"><div class="text-center"><x-ui.spinner /><p class="small text-secondary mt-2 mb-0">{{ __('ui.spinner_default') }}</p></div><div class="text-center"><x-ui.spinner size="small" /><p class="small text-secondary mt-2 mb-0">{{ __('ui.spinner_small') }}</p></div><span class="ui-loading-label">{{ __('ui.loading') }}</span></div></x-ui.card>
        </div>
        <x-ui.modal id="confirm-modal" :title="__('ui.confirm_title')" data-confirmed-text="{{ __('ui.confirm_done') }}"><p>{{ __('ui.confirm_body') }}</p><x-slot:actions><x-ui.button variant="outline-primary" data-bs-dismiss="modal">{{ __('ui.cancel') }}</x-ui.button><x-ui.button variant="danger" data-confirm-action>{{ __('ui.confirm_action') }}</x-ui.button></x-slot:actions></x-ui.modal>
        <div class="kit-grid kit-grid--two mt-4">
            <x-ui.card title="{{ __('ui.tabs_title') }}" subtitle="{{ __('ui.tabs_description') }}"><ul class="nav nav-tabs ui-tabs" id="specimen-tabs" role="tablist"><li class="nav-item" role="presentation"><button class="nav-link active" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview-pane" type="button" role="tab" aria-controls="overview-pane" aria-selected="true">{{ __('ui.tab_overview') }}</button></li><li class="nav-item" role="presentation"><button class="nav-link" id="details-tab" data-bs-toggle="tab" data-bs-target="#details-pane" type="button" role="tab" aria-controls="details-pane" aria-selected="false">{{ __('ui.tab_details') }}</button></li></ul><div class="tab-content ui-tab-content"><div class="tab-pane fade show active" id="overview-pane" role="tabpanel" aria-labelledby="overview-tab" tabindex="0">{{ __('ui.tab_overview_body') }}</div><div class="tab-pane fade" id="details-pane" role="tabpanel" aria-labelledby="details-tab" tabindex="0">{{ __('ui.tab_details_body') }}</div></div></x-ui.card>
            <x-ui.card title="{{ __('ui.accordion_title') }}" subtitle="{{ __('ui.accordion_description') }}"><x-ui.accordion id="kit-accordion" :items="$faq" /></x-ui.card>
        </div>
        <div class="kit-grid kit-grid--two mt-4"><x-ui.card title="{{ __('ui.empty_title') }}" subtitle="{{ __('ui.empty_description') }}"><x-ui.empty-state :title="__('ui.empty_message_title')" :description="__('ui.empty_message_body')"><x-ui.button variant="outline-primary">{{ __('ui.empty_action') }}</x-ui.button></x-ui.empty-state></x-ui.card><x-ui.card title="{{ __('ui.pagination_title') }}" subtitle="{{ __('ui.pagination_description') }}"><p class="small text-secondary">{{ __('ui.pagination_result') }}</p><x-ui.pagination :items="[1, 2, 3, 4]" :current="2" /></x-ui.card></div>
    </section>

    <section class="kit-section" id="forms-kit" aria-labelledby="forms-title">
        <div class="section-heading"><div><p class="eyebrow">{{ __('ui.section_03') }}</p><h2 id="forms-title">{{ __('ui.forms_title') }}</h2></div><p>{{ __('ui.forms_description') }}</p></div>
        <div class="kit-grid kit-grid--two">
            <x-ui.card title="{{ __('ui.fields_title') }}" subtitle="{{ __('ui.fields_description') }}"><form data-showcase-form novalidate><div class="row"><div class="col-md-6"><x-ui.field name="demo-name" :label="__('ui.field_text')" :placeholder="__('ui.field_name_placeholder')" required /></div><div class="col-md-6"><x-ui.field name="demo-email" type="email" :label="__('ui.field_email')" :placeholder="__('ui.field_email_placeholder')" autocomplete="email" required /></div></div><div class="row"><div class="col-md-6"><x-ui.field name="demo-password" type="password" :label="__('ui.field_password')" value="wellness123" autocomplete="new-password" /></div><div class="col-md-6"><x-ui.select name="demo-select" :label="__('ui.field_select')" :options="$specialties" :placeholder="__('ui.select_placeholder')" /></div></div><x-ui.textarea name="demo-notes" :label="__('ui.field_textarea')" :placeholder="__('ui.textarea_placeholder')" :hint="__('ui.textarea_hint')" /><div class="ui-inline-fields"><x-ui.check name="demo-check" :label="__('ui.checkbox_example')" checked /><x-ui.check name="demo-radio" type="radio" value="choice-a" :label="__('ui.radio_example_one')" checked /><x-ui.check name="demo-radio" type="radio" value="choice-b" :label="__('ui.radio_example_two')" /></div><div class="row"><div class="col-md-6"><x-ui.field name="demo-disabled" :label="__('ui.disabled_example')" :value="__('ui.disabled_value')" disabled /></div><div class="col-md-6"><x-ui.field name="demo-invalid" :label="__('ui.validation_example')" :value="__('ui.invalid_value')" :error="__('ui.validation_message')" /></div></div><div class="d-flex align-items-center gap-3"><x-ui.button type="submit">{{ __('ui.form_submit') }}</x-ui.button><span class="small text-secondary" data-form-result data-success="{{ __('ui.form_valid') }}" data-error="{{ __('ui.validation_form_error') }}" role="status"></span></div></form></x-ui.card>
            <div class="d-flex flex-column gap-4"><x-ui.card title="{{ __('ui.search_title') }}" subtitle="{{ __('ui.search_description') }}"><x-ui.search name="kit-search" :label="__('ui.search_label')" :placeholder="__('ui.search_placeholder')" /></x-ui.card><x-ui.card title="{{ __('ui.upload_title') }}" subtitle="{{ __('ui.upload_description') }}"><x-ui.file name="demo-file" :label="__('ui.upload_label')" accept=".pdf,.jpg,.png" :hint="__('ui.upload_hint')" /></x-ui.card></div>
        </div>
    </section>

    <section class="kit-section" id="data-kit" aria-labelledby="data-title">
        <div class="section-heading"><div><p class="eyebrow">{{ __('ui.section_04') }}</p><h2 id="data-title">{{ __('ui.data_title') }}</h2></div><p>{{ __('ui.data_description') }}</p></div>
        <x-ui.card title="{{ __('ui.table_title') }}" subtitle="{{ __('ui.table_description') }}"><x-ui.toolbar :search-label="__('ui.table_search_label')" :search-placeholder="__('ui.table_search_placeholder')" :filters="['status' => ['label' => __('ui.filter_status'), 'options' => $statusOptions]]" /><x-ui.table :caption="__('ui.table_caption')" :headers="[__('ui.table_person'), __('ui.table_specialty'), __('ui.table_status'), __('ui.table_next'), __('ui.table_progress')]"><tr data-table-row data-status="active"><td><div class="d-flex gap-2 align-items-center"><x-ui.avatar name="Camille Bernard" size="sm"/>Camille Bernard</div></td><td>{{ __('ui.specialty_nutrition') }}</td><td><x-ui.badge variant="teal" dot>{{ __('ui.status_active') }}</x-ui.badge></td><td>{{ __('ui.date_tomorrow') }}</td><td><x-ui.progress :value="74" :label="__('ui.goal_progress')" /></td></tr><tr data-table-row data-status="pending"><td><div class="d-flex gap-2 align-items-center"><x-ui.avatar name="Nora Petit" tone="sand" size="sm"/>Nora Petit</div></td><td>{{ __('ui.specialty_wellness') }}</td><td><x-ui.badge variant="sand" dot>{{ __('ui.status_pending') }}</x-ui.badge></td><td>{{ __('ui.date_thursday') }}</td><td><x-ui.progress :value="42" :label="__('ui.goal_progress')" tone="navy" /></td></tr><tr data-table-row data-status="active"><td><div class="d-flex gap-2 align-items-center"><x-ui.avatar name="Alex Moreau" tone="coral" size="sm"/>Alex Moreau</div></td><td>{{ __('ui.specialty_nutrition') }}</td><td><x-ui.badge variant="teal" dot>{{ __('ui.status_active') }}</x-ui.badge></td><td>{{ __('ui.date_next_week') }}</td><td><x-ui.progress :value="88" :label="__('ui.goal_progress')" /></td></tr></x-ui.table><div class="d-flex justify-content-between align-items-center flex-wrap gap-3"><span class="small text-secondary" data-table-count data-count="{{ __('ui.table_count_dynamic') }}">{{ __('ui.table_count') }}</span><x-ui.pagination :items="[1, 2, 3]" :current="1" /></div></x-ui.card>
        <div class="kit-grid kit-grid--two mt-4"><x-ui.card title="{{ __('ui.progress_title') }}" subtitle="{{ __('ui.progress_description') }}"><div class="d-flex flex-column gap-4"><x-ui.progress :value="68" :label="__('ui.progress_consultation')"/><x-ui.progress :value="35" :label="__('ui.progress_followup')" tone="navy"/><x-ui.progress :value="92" :label="__('ui.progress_documents')" tone="sand"/></div></x-ui.card><x-ui.card title="{{ __('ui.timeline_title') }}" subtitle="{{ __('ui.timeline_description') }}"><x-ui.timeline :items="$activities" /></x-ui.card></div>
    </section>
    <p class="kit-endnote">{{ __('ui.kit_endnote') }}</p>
</div>
@endsection
