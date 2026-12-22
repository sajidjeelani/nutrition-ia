@extends('clinical.layout')
@section('clinical-content')
<div class="workspace-page-heading"><div><p class="eyebrow">{{ __('clinical.overview') }}</p><h1>{{ $patient->full_name }}</h1><x-ui.badge variant="teal">{{ __('patients.'.$patient->status) }}</x-ui.badge></div><div class="d-flex gap-2 flex-wrap">@unless($patient->archived_at)<a class="btn btn-outline-primary" href="{{ route('clinical.patients.edit',['locale'=>app()->getLocale(),'patient'=>$patient]) }}">{{ __('patients.edit') }}</a><a class="btn btn-primary" href="{{ route('clinical.consultations.create',['locale'=>app()->getLocale(),'patient'=>$patient]) }}">{{ __('clinical.new_consultation') }}</a>@endunless</div></div>
<x-ui.card :title="__('clinical.overview')"><dl class="row">@foreach(['email'=>__('patients.fields.email'),'phone'=>__('patients.fields.phone'),'date_of_birth'=>__('clinical.dob'),'preferred_language'=>__('clinical.language')] as $key=>$label)<dt class="col-sm-4">{{ $label }}</dt><dd class="col-sm-8">{{ $key==='date_of_birth'?($patient->date_of_birth?->format('d/m/Y')??__('clinical.none')):($key==='preferred_language'?config('localization.supported.'.$patient->preferred_language.'.label'):($patient->$key??__('clinical.none'))) }}</dd>@endforeach</dl></x-ui.card>
<div class="mt-4"><x-ui.card :title="__('clinical.last')">@if($history['consultation'])<p><a href="{{ route('clinical.consultations.show',['locale'=>app()->getLocale(),'consultation'=>$history['consultation']]) }}">{{ $history['consultation']->started_at?->timezone($currentPractitioner->practice->timezone)->format('d/m/Y H:i') }}</a></p><h3>{{ __('clinical.follow_up') }}</h3><p class="text-break">{{ $history['follow_up']??__('clinical.none') }}</p><h3>{{ __('clinical.goals') }}</h3><p class="text-break">{{ $history['goals']??__('clinical.none') }}</p>@else<p>{{ __('clinical.empty') }}</p>@endif</x-ui.card></div>
<h2 class="mt-4">{{ __('clinical.stored_consultations') }}</h2>@include('clinical.consultations.table')
@include('clinical.plans.brief')
@include('clinical.documents.list')
@can('managePortal',$patient)<div class="mt-4">@include('portal.access-panel')</div>@endcan
@unless($patient->archived_at)<form method="post" action="{{ route('clinical.patients.archive',['locale'=>app()->getLocale(),'patient'=>$patient]) }}">@csrf<div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="archive-confirm" required><label class="form-check-label" for="archive-confirm">{{ __('clinical.archive_confirm') }}</label></div><button class="btn btn-outline-danger">{{ __('clinical.archive') }}</button></form>@endunless
@can('delete', $patient)
    <div class="mt-3">@include('clinical.patients.delete-button')</div>
    @include('clinical.patients.delete-modal')
@endcan
@endsection
