@extends('layouts.patients')
@section('workspace-title',__('clinical.title'))
@section('patient-preview-banner')
@endsection
@section('patient-content')
<nav class="d-flex gap-3 flex-wrap mb-4" aria-label="{{ __('clinical.title') }}"><a href="{{ route('clinical.patients.index',['locale'=>app()->getLocale()]) }}">{{ __('patients.title') }}</a><a href="{{ route('clinical.consultations.index',['locale'=>app()->getLocale()]) }}">{{ __('consultations.title') }}</a></nav>
@if(session('clinical_status'))<p class="alert alert-success" role="status">{{ session('clinical_status') }}</p>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="clinical-workspace">@yield('clinical-content')</div>
@endsection
