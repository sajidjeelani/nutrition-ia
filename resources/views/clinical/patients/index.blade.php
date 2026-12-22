@extends('clinical.layout')
@section('clinical-content')
<div class="workspace-page-heading"><h1>{{ __('patients.title') }}</h1><a class="btn btn-primary" href="{{ route('clinical.patients.create',['locale'=>app()->getLocale()]) }}">{{ __('patients.add') }}</a></div>
<x-ui.card>
<form method="get" class="row g-3 mb-4">
<div class="col-12 col-lg-5"><label class="form-label" for="clinical-search">{{ __('patients.search') }}</label><input class="form-control" id="clinical-search" name="search" type="search" maxlength="100" value="{{ $filters['search']??'' }}"></div>
<div class="col-6 col-lg-3"><label class="form-label" for="clinical-status">{{ __('patients.filter_status') }}</label><select class="form-select" id="clinical-status" name="status">@foreach(['all','active','followup','archived'] as $status)<option value="{{ $status }}" @selected(($filters['status']??'all')===$status)>{{ $status==='all'?__('clinical.all'):__('patients.'.$status) }}</option>@endforeach</select></div>
<div class="col-6 col-lg-3"><label class="form-label" for="clinical-sort">{{ __('patients.sort') }}</label><select class="form-select" id="clinical-sort" name="sort">@foreach(['name_asc','name_desc','newest'] as $sort)<option value="{{ $sort }}" @selected(($filters['sort']??'name_asc')===$sort)>{{ __('clinical.'.$sort) }}</option>@endforeach</select></div>
<div class="col-12"><button class="btn btn-outline-primary">{{ __('clinical.filter') }}</button></div>
</form>
@php($canDelete = Gate::allows('deleteAny', \App\Models\Patient::class))
<div class="patient-table-wrap">
    <table class="table patient-table">
        <caption class="visually-hidden">{{ __('patients.title') }}</caption>
        <thead><tr>
            <th scope="col">{{ __('patients.columns.patient') }}</th>
            <th scope="col">{{ __('patients.columns.contact') }}</th>
            <th scope="col">{{ __('clinical.language') }}</th>
            <th scope="col">{{ __('clinical.status') }}</th>
            <th scope="col">{{ __('patients.columns.actions') }}</th>
        </tr></thead>
        <tbody>
        @forelse($patients as $patient)
            <tr>
                <td data-label="{{ __('patients.columns.patient') }}"><a class="patient-person" href="{{ route('clinical.patients.show',['locale'=>app()->getLocale(),'patient'=>$patient]) }}"><x-ui.avatar :name="$patient->full_name" size="sm"/><strong>{{ $patient->full_name }}</strong></a></td>
                <td data-label="{{ __('patients.columns.contact') }}">{{ $patient->email??__('clinical.none') }}<br>{{ $patient->phone }}</td>
                <td data-label="{{ __('clinical.language') }}">{{ config('localization.supported.'.$patient->preferred_language.'.label') }}</td>
                <td data-label="{{ __('clinical.status') }}"><x-ui.badge variant="teal">{{ __('patients.'.$patient->status) }}</x-ui.badge></td>
                <td data-label="{{ __('patients.columns.actions') }}">
                    <div class="d-flex flex-wrap gap-2" role="group" aria-label="{{ __('patients.actions', ['name' => $patient->full_name]) }}">
                        @unless($patient->archived_at)
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('clinical.patients.edit', ['locale' => app()->getLocale(), 'patient' => $patient]) }}">{{ __('patients.edit') }}</a>
                        @endunless
                        @if($canDelete) @include('clinical.patients.delete-button') @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="5">{{ __('clinical.empty') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $patients->links() }}
</x-ui.card>
@if($canDelete)
    @foreach($patients as $patient)
        @include('clinical.patients.delete-modal')
    @endforeach
@endif
@endsection
