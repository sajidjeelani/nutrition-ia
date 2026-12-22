@extends('layouts.consultations', ['pageLabel' => __('consultations.workspace')])
@section('consultation-content')
<div class="workspace-page-heading"><div><p class="eyebrow">{{ __('consultations.eyebrow') }}</p><h1>{{ __('consultations.workspace') }}</h1><p>{{ __('consultations.workspace_copy') }}</p></div><a class="btn btn-outline-primary" href="{{ route('preview.consultations.show', ['locale' => app()->getLocale(), 'fixture' => $consultation['id']]) }}">{{ __('consultations.view') }}</a></div>
<x-consultations.workspace :patient="$patient" :consultation="$consultation" />
@endsection
