@extends('clinical.layout')
@push('styles')@vite(['resources/css/consultations.css','resources/css/patient-engagement.css'])@endpush
@section('clinical-content')
<div class="workspace-page-heading"><div><h1>{{ $generated ? __('stored_plan.care_plan_heading') : __('stored_plan.title') }}</h1><p>{{ $patient['first_name'].' '.$patient['last_name'] }}</p></div><a href="{{ route('clinical.consultations.workspace', ['locale' => app()->getLocale(), 'consultation' => $consultation]) }}">{{ __('consultations.workspace') }}</a></div>
<div class="stored-plan-editor @if($generated) stored-plan-editor--generated @endif" data-patient="{{ $patient['id'] }}" data-stored-plan="{{ json_encode(['initial'=>$initial,'source'=>$source,'saveUrl'=>route('clinical.plans.save',['locale'=>app()->getLocale(),'consultation'=>$consultation]),'approveUrl'=>route('clinical.plans.approve',['locale'=>app()->getLocale(),'plan'=>$initial['public_id']]),'labels'=>__('stored_plan'),'fixtures'=>['fr'=>trans('engagement.fixture',[],'fr'),'en'=>trans('engagement.fixture',[],'en')],'fields'=>__('nutrition_plan.fields')],JSON_UNESCAPED_UNICODE) }}"
    @if($generated) data-generated-plan="{{ json_encode($generated, JSON_UNESCAPED_UNICODE) }}" @endif
    data-plan-matches="{{ json_encode(['choices'=>$matches,'labels'=>__('plan_nutrition'),'searchUrl'=>route('clinical.plans.food-search',['locale'=>app()->getLocale()]),'compositionUrl'=>route('clinical.plans.composition',['locale'=>app()->getLocale(),'consultation'=>$consultation])],JSON_UNESCAPED_UNICODE) }}">
@if($generated)
<div class="stored-plan-intro">
    <span class="stored-plan-intro__eyebrow">{{ __('stored_plan.ai_draft') }}</span>
    <h2>{{ __('stored_plan.review_heading') }}</h2>
    <p>{{ __('stored_plan.review_intro') }}</p>
</div>
@endif
<div class="d-flex flex-wrap gap-2 mb-4" role="tablist" aria-label="{{ __('stored_plan.title') }}" data-workspace-tabs><button class="btn btn-outline-primary is-active" type="button" role="tab" data-workspace-view="consultation">{{ __('stored_plan.setup') }}</button><button class="btn btn-outline-primary" type="button" role="tab" data-workspace-view="plan">{{ __('stored_plan.title') }}</button></div>
<div data-plan-consultation><x-consultations.nutrition-plan-entry :patient="$patient"/>@unless($initial['plan'] || $generated)<div class="consultation-panel mt-4"><p>{{ __('stored_plan.example_notice') }}</p><button type="button" class="btn btn-outline-primary" data-stored-example>{{ __('stored_plan.example') }}</button></div>@endunless</div>
<x-consultations.nutrition-plan :patient="$patient" :consultation="['id'=>$consultation->public_id]" :persisted="true">
    <p class="small mt-3" role="status" data-composition-status></p>
    <div data-composition-result>@include('nutrition.plan-summary')</div>
</x-consultations.nutrition-plan>
<div class="stored-plan-save-panel">
    <div>
        <h2>{{ __('stored_plan.save_heading') }}</h2>
        <p>{{ __('stored_plan.save_hint') }}</p>
        <span role="status" aria-live="polite" data-stored-status></span>
    </div>
    <div class="stored-plan-save-panel__actions">
        <div><label class="form-label" for="stored-plan-locale">{{ __('stored_plan.plan_language') }}</label><select class="form-select" id="stored-plan-locale" data-stored-locale>@foreach(config('localization.supported') as $code=>$language)<option value="{{ $code }}" @selected($code===$initial['locale'])>{{ $language['label'] }}</option>@endforeach</select></div>
        <button type="button" class="btn btn-primary" data-stored-save disabled>{{ __('stored_plan.save') }}</button>
    </div>
</div>
@include('nutrition.ingredient-match')
<div class="modal fade" tabindex="-1" aria-labelledby="approve-heading" data-stored-approve-modal>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h2 class="modal-title h5" id="approve-heading">{{ __('stored_plan.approve') }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('stored_plan.close') }}"></button></div>
            <div class="modal-body">
                <p class="mb-0">{{ __('stored_plan.approve_notice') }}</p>
                @if(($composition['coverage'] ?? null) !== 'complete')<p class="alert alert-warning mt-3 mb-0">{{ __('plan_nutrition.approval_notice') }}</p>@endif
                <p class="alert alert-danger mt-3 mb-0" role="alert" data-stored-approve-error hidden></p>
            </div>
            <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">{{ __('stored_plan.close') }}</button><button class="btn btn-primary" type="button" data-stored-confirm-approve>{{ __('stored_plan.approve_confirm') }}</button></div>
        </div>
    </div>
</div>
</div>
@endsection
