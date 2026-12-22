@extends('portal.layout')
@push('styles')@vite('resources/css/help.css')@endpush
@section('portal-content')
    @include('help.faq', ['audience' => 'patient'])
@endsection
