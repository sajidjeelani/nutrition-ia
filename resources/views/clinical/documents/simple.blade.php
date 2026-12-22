@extends('clinical.layout')
@push('styles')@vite('resources/css/consultations.css')@endpush
@section('clinical-content')
<div class="workspace-page-heading"><div><p class="eyebrow">{{ __('simple_document.eyebrow') }}</p><h1>{{ __('simple_document.title') }}</h1><p>{{ $consultation->patient->full_name }}</p></div><a href="{{ route('clinical.consultations.show',['locale'=>app()->getLocale(),'consultation'=>$consultation]) }}">{{ __('simple_document.back') }}</a></div>

@if(session('clinical_status'))<div class="alert alert-success" role="status">{{ session('clinical_status') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

<form method="post" action="{{ route('clinical.documents.simple-save',['locale'=>app()->getLocale(),'consultation'=>$consultation]) }}" class="consultation-panel simple-document-form">
    @csrf
    <input type="hidden" name="document_id" value="{{ $simple && $editable ? $document->public_id : '' }}">
    <input type="hidden" name="version" value="{{ $simple && $editable ? $document->version : 0 }}">
    <div class="mb-4"><label for="document-summary" class="form-label fw-semibold">{{ __('simple_document.summary') }}</label><textarea id="document-summary" name="summary" class="form-control simple-document-summary" rows="16" maxlength="4000" @readonly(!$editable) required>{{ old('summary',$summary) }}</textarea></div>
    <div class="mb-4"><label for="document-extra" class="form-label fw-semibold">{{ __('simple_document.extra_details') }}</label><textarea id="document-extra" name="extra_details" class="form-control" rows="5" maxlength="4000" @readonly(!$editable)>{{ old('extra_details',$extra) }}</textarea></div>
    @if($editable)<div class="d-flex flex-wrap gap-3 justify-content-end"><button class="btn btn-outline-primary" type="submit" name="intent" value="draft">{{ __('simple_document.save_draft') }}</button><button class="btn btn-primary" type="submit" name="intent" value="share">{{ __('simple_document.save_share') }}</button></div>@endif
</form>
@endsection
