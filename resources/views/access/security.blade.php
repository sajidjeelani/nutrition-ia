@extends('access.layout')
@section('access-content')
<div class="workspace-page-heading"><div><h1>{{ __('security.title') }}</h1><p>{{ __('security.activity_copy') }}</p></div></div>
<form class="card p-4 mb-4" method="get" action="{{ route('practice.security',['locale'=>app()->getLocale()]) }}">
<div class="row g-3 align-items-end">
<div class="col-12 col-md-6 col-xl-3"><label class="form-label" for="audit-date">{{ __('security.date') }}</label><input class="form-control" id="audit-date" type="date" name="date" value="{{ $filters['date']??'' }}"></div>
<div class="col-12 col-md-6 col-xl-3"><label class="form-label" for="audit-actor">{{ __('security.actor') }}</label><select class="form-select" id="audit-actor" name="actor"><option value="">{{ __('security.all') }}</option>@foreach($actors as $actor)<option value="{{ $actor }}" @selected(($filters['actor']??'')==$actor)>{{ __('security.user_reference',['id'=>$actor]) }}</option>@endforeach</select></div>
<div class="col-12 col-xl-4"><label class="form-label" for="audit-action">{{ __('security.action') }}</label><select class="form-select" id="audit-action" name="action"><option value="">{{ __('security.all') }}</option>@foreach(config('audit.actions') as $action)<option @selected(($filters['action']??'')===$action)>{{ $action }}</option>@endforeach</select></div>
<div class="col-12 col-xl-2"><button class="btn btn-primary w-100">{{ __('security.filter') }}</button></div>
</div><a class="mt-3" href="{{ route('practice.security',['locale'=>app()->getLocale()]) }}">{{ __('security.clear') }}</a></form>
<div class="card p-3 p-md-4"><div class="table-responsive d-none d-lg-block"><table class="table align-middle"><caption>{{ __('security.events_caption') }}</caption><thead><tr><th scope="col">{{ __('security.date') }}</th><th scope="col">{{ __('security.actor') }}</th><th scope="col">{{ __('security.action') }}</th><th scope="col">{{ __('security.resource') }}</th></tr></thead><tbody>@forelse($events as $event)<tr><td class="text-nowrap">{{ $event->occurred_at->format('Y-m-d H:i:s') }}</td><td>{{ $event->actor_user_id?__('security.user_reference',['id'=>$event->actor_user_id]):__('security.anonymous') }}</td><td class="text-break">{{ $event->action }}</td><td>{{ $event->resource_type??__('security.none') }}</td></tr>@empty<tr><td colspan="4">{{ __('security.empty') }}</td></tr>@endforelse</tbody></table></div>
<ol class="list-unstyled d-lg-none mb-0" aria-label="{{ __('security.events_caption') }}">
@forelse($events as $event)
<li class="border-bottom py-3"><dl class="row g-2 mb-0">
<dt class="col-12 col-sm-4 small text-muted">{{ __('security.date') }}</dt><dd class="col-12 col-sm-8 mb-2">{{ $event->occurred_at->format('Y-m-d H:i:s') }}</dd>
<dt class="col-12 col-sm-4 small text-muted">{{ __('security.actor') }}</dt><dd class="col-12 col-sm-8 mb-2">{{ $event->actor_user_id?__('security.user_reference',['id'=>$event->actor_user_id]):__('security.anonymous') }}</dd>
<dt class="col-12 col-sm-4 small text-muted">{{ __('security.action') }}</dt><dd class="col-12 col-sm-8 text-break mb-2">{{ $event->action }}</dd>
<dt class="col-12 col-sm-4 small text-muted">{{ __('security.resource') }}</dt><dd class="col-12 col-sm-8 text-break mb-0">{{ $event->resource_type??__('security.none') }}</dd>
</dl></li>
@empty<li class="py-3">{{ __('security.empty') }}</li>@endforelse
</ol>
<div class="mt-3">{{ $events->links() }}</div></div>
<p class="small text-muted mt-3">{{ __('security.activity_limits') }}</p>
@endsection
