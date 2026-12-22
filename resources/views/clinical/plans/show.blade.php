@extends('clinical.layout')
@push('styles')@vite(['resources/css/consultations.css','resources/css/patient-engagement.css'])@endpush
@section('clinical-content')
<div class="workspace-page-heading"><h1>{{ __('stored_plan.approved') }}</h1><a href="{{ route('clinical.plans.index',['locale'=>app()->getLocale(),'consultation'=>$plan->consultation]) }}">{{ __('stored_plan.back') }}</a></div>
<p class="alert alert-info">{{ __('stored_plan.read_only') }} · {{ $plan->approved_at->timezone($currentPractitioner->practice->timezone)->format('d/m/Y H:i') }}</p>
<a class="btn btn-primary mb-4" href="{{ route('clinical.engagement.show',['locale'=>app()->getLocale(),'patient'=>$plan->patient,'plan'=>$plan]) }}">{{ __('stored_plan.patient_view') }}</a>
<a class="btn btn-outline-primary mb-4" href="{{ route('clinical.literacy.show',['locale'=>app()->getLocale(),'sourceType'=>'nutrition_plan','source'=>$plan]) }}">{{ __('stored_documents.explanations') }}</a>
@include('clinical.plans.patient', ['patientPlan'=>$snapshot['plan']])
@include('nutrition.plan-summary')
@endsection
