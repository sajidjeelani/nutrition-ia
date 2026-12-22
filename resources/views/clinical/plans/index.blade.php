@extends('clinical.layout')
@section('clinical-content')
<div class="workspace-page-heading"><div><h1>{{ __('stored_plan.title') }}</h1><p>{{ $consultation->patient->full_name }}</p></div>@if($consultation->saved_at&&!$consultation->patient->archived_at)<a class="btn btn-primary" href="{{ route('clinical.plans.create',['locale'=>app()->getLocale(),'consultation'=>$consultation]) }}">{{ __('stored_plan.new') }}</a>@endif</div>
<a href="{{ route('clinical.consultations.show',['locale'=>app()->getLocale(),'consultation'=>$consultation]) }}">{{ __('stored_plan.back') }}</a>
<div class="row g-4 mt-2">@forelse($plans as $plan)<div class="col-md-6"><x-ui.card><h2 class="h4">{{ $plan->content['plan_title'] }}</h2><p>{{ __('stored_plan.'.$plan->status) }} · {{ $plan->updated_at->format('d/m/Y H:i') }}</p><a class="btn btn-outline-primary" href="{{ route('clinical.plans.show',['locale'=>app()->getLocale(),'plan'=>$plan]) }}">{{ __('stored_plan.open') }}</a></x-ui.card></div>@empty<p>{{ __('stored_plan.empty') }}</p>@endforelse</div>
@endsection
