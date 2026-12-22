@extends('layouts.nutritionist')
@section('workspace-title',__('access.title'))
@section('content')
<div class="workspace-page access-page">
@if(session('access_status'))<p class="alert alert-success" role="status">{{ session('access_status') }}</p>@endif
@if($errors->any())<div class="alert alert-danger" role="alert" tabindex="-1"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('access-content')
</div>
@endsection
