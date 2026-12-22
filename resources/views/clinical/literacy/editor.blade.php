@extends('clinical.layout')
@push('styles')@vite(['resources/css/consultations.css','resources/css/patient-engagement.css'])@endpush
@section('clinical-content')
<div class="workspace-page-heading"><div><h1>{{ __('stored_documents.explanations') }}</h1><p>{{ $source->patient->full_name }} · {{ $sourceType==='nutrition_plan'?$source->content['plan_title']:$source->title }}</p></div><a href="{{ $sourceType==='nutrition_plan'?route('clinical.plans.show',['locale'=>app()->getLocale(),'plan'=>$source]):route('clinical.documents.show',['locale'=>app()->getLocale(),'document'=>$source]) }}">{{ __('stored_documents.back_source') }}</a></div>
<p class="alert alert-info">{{ __('stored_documents.language_hint',['language'=>config('localization.supported.'.$source->locale.'.label')]) }}</p>
<div data-stored-literacy="{{ json_encode(['initial'=>$initial,'sections'=>$sections,'sectionLabels'=>$sourceType==='clinical_document'?$source->sections->mapWithKeys(fn($s)=>['document.'.$s->section_key=>$s->heading])->all():[],'planLabels'=>__('nutrition_plan'),'sourceType'=>$sourceType,'locale'=>$source->locale,'documentType'=>$sourceType==='clinical_document'?$source->document_type:null,'labels'=>__('stored_documents'),'saveUrl'=>route('clinical.literacy.save',['locale'=>app()->getLocale(),'sourceType'=>$sourceType,'source'=>$source])],JSON_UNESCAPED_UNICODE) }}">
<div class="consultation-panel d-flex gap-3 flex-wrap align-items-center mb-4"><button class="btn btn-primary" type="button" data-material-save>{{ __('stored_documents.save_explanations') }}</button><span role="status" aria-live="polite" data-material-status>{{ __('stored_documents.explanations_notice') }}</span></div>
<x-health-literacy.editor :source-type="$sourceType==='clinical_document'?'patient_document':'nutrition_plan'" :persisted="true" :preferred-locale="$source->locale" :generate-url="route('clinical.literacy.generate',['locale'=>app()->getLocale(),'sourceType'=>$sourceType,'source'=>$source])"/>
</div>
@endsection
