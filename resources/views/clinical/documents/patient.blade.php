@extends('layouts.preview-shell')
@section('page-title',$material['title'])
@push('styles')@vite(['resources/css/consultations.css','resources/css/patient-engagement.css'])@endpush
@section('layout')
<div class="engagement-page"><header class="engagement-site-header"><div class="container"><a class="brand" href="{{ route('locale.home',['locale'=>app()->getLocale()]) }}">@include('partials.brand')</a><x-ui.language-switcher/></div></header><main class="container engagement-page-main" id="main-content" tabindex="-1">
<article class="clinical-document-paper patient-document" data-stored-patient-document="{{ json_encode(['sections'=>$material['sections'],'annotations'=>$annotations,'labels'=>__('health_literacy')],JSON_UNESCAPED_UNICODE) }}"><h1 class="h2">{{ $material['title'] }}</h1><p>{{ $material['patient_name'] }} · {{ $material['date'] }}</p>@foreach($material['sections'] as $section)@if(trim($section['content'])!=='')<section><h2 class="h4">{{ $section['heading'] }}</h2><p data-hl-section="document.{{ $section['key'] }}" class="clinical-preserved-text">{{ $section['content'] }}</p></section>@endif @endforeach @if($material['closing'])<p class="clinical-preserved-text">{{ $material['closing'] }}</p>@endif</article>
</main></div>
@endsection
