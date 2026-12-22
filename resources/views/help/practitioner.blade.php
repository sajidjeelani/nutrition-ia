@extends('access.layout')
@section('workspace-title', __('help.practitioner.heading'))
@push('styles')@vite('resources/css/help.css')@endpush
@section('access-content')
    @include('help.faq', ['audience' => 'practitioner'])
@endsection
