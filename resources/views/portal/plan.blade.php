@extends('portal.layout')
@push('styles')@vite(['resources/css/consultations.css','resources/css/patient-engagement.css'])@endpush
@section('portal-content')
<div class="d-flex justify-content-between flex-wrap gap-3 mb-4"><h1 class="h2">{{ __('portal.plan') }}</h1><a class="btn btn-primary" href="{{ route('patient.checkins',['locale'=>app()->getLocale(),'plan'=>$planId]) }}">{{ __('portal.check_in') }}</a></div>
<div data-stored-patient-plan="{{ json_encode(['plan'=>array_merge($material,['practitioner_notes'=>$material['shared_note']??null]),'patientName'=>$portalPatient->full_name,'share'=>true,'locale'=>$materialLocale,'labels'=>__('nutrition_plan'),'annotations'=>$annotations,'sections'=>$sections,'healthLabels'=>__('health_literacy')],JSON_UNESCAPED_UNICODE) }}"><x-nutrition-plan.patient-preview/></div>
@include('nutrition.plan-summary')
@endsection
