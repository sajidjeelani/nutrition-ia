@extends('access.layout')
@section('access-content')
<div class="workspace-page-heading"><div><h1>{{ __('access.choose') }}</h1><p>{{ __('access.choose_copy') }}</p></div></div>
<div class="row g-4">@forelse($memberships as $membership)<div class="col-12 col-md-6"><form class="card h-100 p-4" method="post" action="{{ route('practice.select',['locale'=>app()->getLocale()]) }}" data-access-form>@csrf<input type="hidden" name="membership" value="{{ $membership->public_id }}"><h2 class="h4">{{ $membership->practice->name }}</h2><p class="text-secondary">{{ __('access.'.$membership->role) }}</p><button class="btn btn-primary mt-auto" data-access-submit>{{ __('access.enter') }}</button></form></div>@empty<p>{{ __('access.empty') }}</p>@endforelse</div>
@endsection
