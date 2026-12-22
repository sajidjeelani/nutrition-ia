@extends('access.layout')
@section('access-content')
<div class="workspace-page-heading"><div><p class="eyebrow">{{ __('portal.access') }}</p><h1>{{ $patient->full_name }}</h1></div></div>
@include('portal.access-panel')
@endsection
