@extends('portal.layout')
@push('styles')@vite(['resources/css/consultations.css','resources/css/patient-engagement.css'])@endpush
@section('portal-content')
<article class="card p-4 patient-document" data-stored-patient-document="{{ json_encode(['sections'=>$material['sections'],'annotations'=>$annotations,'labels'=>__('health_literacy')],JSON_UNESCAPED_UNICODE) }}"><h1 class="h2">{{ $material['title'] }}</h1><p>{{ $material['date'] }}</p>@foreach($material['sections'] as $section)<section class="mb-4"><h2 class="h4">{{ $section['heading'] }}</h2><p data-hl-section="document.{{ $section['key'] }}" class="clinical-preserved-text">{{ $section['content'] }}</p></section>@endforeach @if($material['closing'])<p class="clinical-preserved-text">{{ $material['closing'] }}</p>@endif</article>
@endsection
