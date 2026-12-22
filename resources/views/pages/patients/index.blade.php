@extends('layouts.patients')
@section('workspace-title', __('patients.title'))

@section('patient-content')
<x-ui.breadcrumbs :items="[['label' => __('layouts.nav_dashboard'), 'url' => route('preview.nutritionist', ['locale' => app()->getLocale()])], ['label' => __('patients.title')]]" />
<div class="workspace-page-heading"><div><p class="eyebrow">{{ __('layouts.practice_workspace') }}</p><h1>{{ __('patients.title') }}</h1><p>{{ __('patients.list_intro') }}</p></div><a class="btn btn-primary" href="{{ route('preview.patients.create', ['locale' => app()->getLocale()]) }}"><x-ui.icon name="plus" />{{ __('patients.add') }}</a></div>
<div class="patient-list-metrics">@foreach(['total' => count($patients), 'active' => collect($patients)->where('status','active')->count(), 'followup' => collect($patients)->where('status','followup')->count()] as $key => $value)<div><span>{{ __('patients.list_metrics.'.$key) }}</span><strong>{{ $value }}</strong></div>@endforeach</div>
<x-ui.card>
<div data-patient-list data-locale="{{ app()->getLocale() }}" data-range="{{ __('patients.range') }}" data-range-one="{{ __('patients.range_one') }}" data-page-label="{{ __('patients.page') }}" data-previous="{{ __('ui.previous') }}" data-next="{{ __('ui.next') }}" data-loading-done="{{ __('patients.loading_done') }}" data-toast-copy="{{ __('patients.toast_copy') }}">
    <div class="patient-toolbar">
        <div class="patient-search"><label class="form-label visually-hidden" for="patient-search">{{ __('patients.search') }}</label><x-ui.icon name="search" /><input class="form-control" type="search" id="patient-search" placeholder="{{ __('patients.search_placeholder') }}" autocomplete="off"></div>
        <div><label class="form-label" for="patient-status">{{ __('patients.filter_status') }}</label><select class="form-select" id="patient-status"><option value="">{{ __('patients.all') }}</option>@foreach(['active','followup','archived'] as $status)<option value="{{ $status }}">{{ __('patients.'.$status) }}</option>@endforeach</select></div>
        <div><label class="form-label" for="patient-sort">{{ __('patients.sort') }}</label><select class="form-select" id="patient-sort">@foreach(__('patients.sort_options') as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
        <div class="dropdown"><button class="btn btn-outline-primary patient-menu-button" type="button" data-bs-toggle="dropdown" aria-label="{{ __('patients.demo_actions') }}" aria-expanded="false"><x-ui.icon name="more" /></button><ul class="dropdown-menu dropdown-menu-end"><li><button class="dropdown-item" type="button" data-patient-loading disabled>{{ __('patients.loading_demo') }}</button></li><li><button class="dropdown-item" type="button" data-patient-toast disabled>{{ __('patients.notification_demo') }}</button></li></ul></div>
    </div>
    <p class="patient-table-hint" id="patient-table-hint">{{ __('patients.table_hint') }}</p>
    <div class="patient-loading d-none" data-patient-loading-state role="status"><x-ui.spinner /><span>{{ __('patients.loading') }}</span></div>
    <div class="patient-table-wrap" data-patient-results tabindex="0" role="region" aria-label="{{ __('patients.table_caption') }}" aria-describedby="patient-table-hint">
        <table class="table patient-table"><caption class="visually-hidden">{{ __('patients.table_caption') }}</caption><thead><tr>@foreach(__('patients.columns') as $column)<th scope="col">{{ $column }}</th>@endforeach</tr></thead><tbody>
        @foreach($patients as $patient)
            @php($fullName = $patient['first_name'].' '.$patient['last_name'])
            <tr data-patient-row data-id="{{ $patient['id'] }}" data-name="{{ $patient['last_name'].' '.$patient['first_name'] }}" data-email="{{ $patient['email'] }}" data-phone="{{ $patient['phone'] }}" data-status="{{ $patient['status'] }}" data-last="{{ $patient['last_consultation'] }}" data-next="{{ $patient['next_appointment'] }}">
                <td data-label="{{ __('patients.columns.patient') }}"><a class="patient-person" href="{{ route('preview.patients.show', ['locale' => app()->getLocale(), 'patient' => $patient['id']]) }}"><x-ui.avatar :name="$fullName" :tone="$loop->index % 3 === 1 ? 'sand' : 'teal'" size="sm" /><strong>{{ $fullName }}</strong></a></td>
                <td data-label="{{ __('patients.columns.contact') }}"><span class="patient-contact-line">{{ $patient['email'] }}</span><span class="patient-contact-muted">{{ $patient['phone'] }}</span></td>
                <td data-label="{{ __('patients.columns.last') }}"><x-patients.date :value="$patient['last_consultation']" /></td>
                <td data-label="{{ __('patients.columns.next') }}"><x-patients.date :value="$patient['next_appointment']" time /></td>
                <td data-label="{{ __('patients.columns.status') }}"><x-ui.badge :variant="$patient['status'] === 'active' ? 'teal' : ($patient['status'] === 'followup' ? 'sand' : 'navy')" dot>{{ __('patients.'.$patient['status']) }}</x-ui.badge></td>
                <td data-label="{{ __('patients.columns.actions') }}"><div class="patient-row-actions"><a class="patient-action-link" href="{{ route('preview.patients.show', ['locale' => app()->getLocale(), 'patient' => $patient['id']]) }}" aria-label="{{ __('patients.view').' · '.$fullName }}"><x-ui.icon name="arrow" /><span class="visually-hidden">{{ __('patients.view') }}</span></a><a class="patient-action-link" href="{{ route('preview.patients.edit', ['locale' => app()->getLocale(), 'patient' => $patient['id']]) }}" aria-label="{{ __('patients.edit').' · '.$fullName }}"><x-ui.icon name="edit" /><span class="visually-hidden">{{ __('patients.edit') }}</span></a></div></td>
            </tr>
        @endforeach
        </tbody></table>
    </div>
    <div class="d-none" data-patient-empty><x-ui.empty-state :title="__('patients.empty_title')" :description="__('patients.empty_copy')"><button class="btn btn-outline-primary" type="button" data-patient-reset>{{ __('patients.reset') }}</button></x-ui.empty-state></div>
    <div class="patient-list-footer"><p role="status" aria-live="polite" aria-atomic="true" data-patient-count>{{ __('patients.count', ['count' => count($patients)]) }}</p><nav aria-label="{{ __('ui.pagination_label') }}"><ul class="pagination mb-0" data-patient-pagination></ul></nav></div>
</div>
</x-ui.card>
@endsection

