@extends($staff ? 'access.layout' : 'portal.layout')
@section($staff ? 'access-content' : 'portal-content')
@php($base=$staff?'practice.privacy.':'patient.privacy.')
@php($params=['locale'=>app()->getLocale(),'rights'=>$row->public_id])
<a class="d-inline-block mb-3" href="{{ route($base.'index',['locale'=>app()->getLocale()]) }}">{{ __('privacy.back') }}</a>
<div class="d-flex flex-wrap gap-3 justify-content-between mb-4"><div><h1 class="h2">{{ __('privacy.types.'.$row->type) }}</h1><p class="text-secondary">{{ __('privacy.date') }}: {{ $row->requested_at->format('d/m/Y H:i') }}</p></div><span class="badge text-bg-light align-self-start text-wrap">{{ __('privacy.statuses.'.$row->status) }}</span></div>
<p class="alert alert-info">{{ __('privacy.boundary') }} {{ __('privacy.review_boundary') }}</p>
<div class="row g-4"><div class="col-12 col-xl-6"><section class="card p-4"><h2 class="h5">{{ __('privacy.type') }}</h2>
@if($staff)<p>{{ $row->patient->full_name }}</p>
@endif<p class="text-break">{{ $row->explanation ?: __('privacy.unknown') }}</p><dl class="row mb-0"><dt class="col-sm-5">{{ __('privacy.identity') }}</dt><dd class="col-sm-7">{{ __($row->identity_verified_at?'privacy.verified':'privacy.not_verified') }}</dd>
@if($staff)<dt class="col-sm-5">{{ __('privacy.assigned') }}</dt><dd class="col-sm-7">{{ $row->assignedTo?->name ?? __('privacy.unassigned') }}</dd>
@endif</dl>

@if($row->decision)<h3 class="h6 mt-3">{{ __('privacy.decision') }}</h3><p>{{ __('privacy.statuses.'.$row->decision) }} — {{ __('privacy.reasons.'.$row->decision_reason_code) }}</p>
@if($staff && $row->decision_notes)<p class="text-break">{{ $row->decision_notes }}</p>
@endif 
@endif

@if($row->completion_reference)<p class="text-break">{{ __('privacy.reference') }}: {{ $row->completion_reference }}</p>
@endif

@unless($staff)
@if(in_array($row->status,['submitted','identity_verification_required'],true))<form method="post" action="{{ route($base.'act',$params) }}" class="mt-3">@csrf<input type="hidden" name="version" value="{{ $row->version }}"><button name="action" value="cancel" class="btn btn-outline-danger">{{ __('privacy.cancel') }}</button></form>
@endif 
@endunless</section>
<section class="card p-4 mt-4"><h2 class="h5">{{ __('privacy.events') }}</h2><ol class="mb-0 ps-3">
@foreach($row->events as $event)<li class="py-2"><strong>{{ __('privacy.actions.'.$event->action) }}</strong><span class="d-block small text-secondary">{{ $event->created_at->format('d/m/Y H:i') }} · {{ __('privacy.statuses.'.$event->to_status) }}</span></li>
@endforeach</ol></section></div>
<div class="col-12 col-xl-6">

@if($staff && !in_array($row->status,['completed','cancelled','rejected'],true))<section class="card p-4"><h2 class="h5 mb-3">{{ __('privacy.queue') }}</h2><form method="post" action="{{ route($base.'act',$params) }}" class="d-flex flex-wrap gap-2 align-items-end mb-4">@csrf<input type="hidden" name="version" value="{{ $row->version }}"><div class="flex-grow-1"><label for="assignee" class="form-label">{{ __('privacy.assigned') }}</label><select name="assigned_to_user_id" id="assignee" class="form-select" required>
@foreach($members as $member)<option value="{{ $member->user_id }}" @selected($row->assigned_to_user_id===$member->user_id)>{{ $member->user->name }}</option>
@endforeach</select></div><button name="action" value="assign" class="btn btn-outline-primary">{{ __('privacy.assign') }}</button></form>

@if(in_array($row->status,['submitted','identity_verification_required','waiting_for_information'],true) || ($row->status==='under_review' && !$row->identity_verified_at))<form method="post" action="{{ route($base.'act',$params) }}" class="d-flex flex-wrap gap-2">@csrf<input type="hidden" name="version" value="{{ $row->version }}">
@if(!$row->identity_verified_at)<button name="action" value="verify" class="btn btn-secondary">{{ __('privacy.verify') }}</button>
@endif 
@if($row->status!=='under_review')<button name="action" value="review" class="btn btn-outline-primary">{{ __('privacy.review') }}</button>
@endif
@if($row->status==='submitted')<button name="action" value="identity_required" class="btn btn-outline-primary">{{ __('privacy.identity_required') }}</button>
@endif</form>
@endif

@if($row->status==='under_review')<form method="post" action="{{ route($base.'act',$params) }}" class="d-grid gap-3">@csrf<input type="hidden" name="version" value="{{ $row->version }}"><div><label class="form-label" for="decision">{{ __('privacy.decision') }}</label><select name="decision" class="form-select" id="decision">
@foreach(['approved','partially_approved','rejected'] as $key)<option value="{{ $key }}">{{ __('privacy.statuses.'.$key) }}</option>
@endforeach</select></div><div><label class="form-label" for="reason">{{ __('privacy.reason') }}</label><select name="reason_code" class="form-select" id="reason">
@foreach(\App\Services\Privacy\RightsWorkflow::REASONS as $key)<option value="{{ $key }}">{{ __('privacy.reasons.'.$key) }}</option>
@endforeach</select></div><div><label class="form-label" for="decision-notes">{{ __('privacy.decision_notes') }}</label><textarea name="decision_notes" id="decision-notes" class="form-control" rows="3" maxlength="500"></textarea></div><div class="d-flex flex-wrap gap-2"><button class="btn btn-primary" name="action" value="decide">{{ __('privacy.decide') }}</button><button class="btn btn-outline-primary" name="action" value="wait">{{ __('privacy.wait') }}</button></div></form>
@endif

@if(in_array($row->status,['approved','partially_approved'],true) && $row->type!=='account_closure')<form method="post" action="{{ route($base.'act',$params) }}">@csrf<input type="hidden" name="version" value="{{ $row->version }}"><button class="btn btn-primary" name="action" value="process">{{ __('privacy.process') }}</button></form>
@endif

@if(($row->status==='processing' && !in_array($row->type,['erasure_review','account_closure'],true)) || (in_array($row->status,['approved','partially_approved','processing'],true) && $row->type==='account_closure'))<form method="post" action="{{ route($base.'act',$params) }}" class="d-grid gap-3 mt-3">@csrf<input type="hidden" name="version" value="{{ $row->version }}"><p class="small text-secondary">{{ __('privacy.correction_boundary') }}</p><div><label class="form-label" for="reference">{{ __('privacy.reference') }}</label><input class="form-control" name="completion_reference" id="reference" maxlength="120" required></div>
@if($row->type==='account_closure')<label class="d-flex gap-2 align-items-start"><input class="form-check-input flex-shrink-0" type="checkbox" name="confirmed" value="1" required><span>{{ __('privacy.closure_confirm') }}</span></label>
@endif<button class="btn {{ $row->type==='account_closure'?'btn-danger':'btn-primary' }}" name="action" value="{{ $row->type==='account_closure'?'close_account':'complete' }}">{{ __($row->type==='account_closure'?'privacy.close_account':'privacy.complete') }}</button></form>
@endif

@if($row->type==='erasure_review')<p class="mt-3 text-secondary">{{ __('privacy.no_erasure') }}</p>
@endif</section>
@endif

@if(in_array($row->type,['access','export'],true) && in_array($row->decision,['approved','partially_approved'],true))<section class="card p-4 mt-4"><h2 class="h5">{{ __('privacy.export') }}</h2><p class="text-secondary">{{ __('privacy.export_scope') }}</p>
@if($staff)<form method="post" action="{{ route($base.'generate',$params) }}" class="d-grid gap-3">@csrf<fieldset><legend class="h6">{{ __('privacy.export') }}</legend>
@foreach(\App\Services\Privacy\ExportRegistry::ALLOWED as $category)<label class="d-flex gap-2 align-items-start py-1"><input class="form-check-input flex-shrink-0" type="checkbox" name="categories[]" value="{{ $category }}"><span>{{ __('privacy.categories.'.$category) }}</span></label>
@endforeach</fieldset><button class="btn btn-primary">{{ __('privacy.generate') }}</button></form>
@endif 
@foreach($exports as $export)<div class="border-top pt-3 mt-3"><p class="small text-secondary">{{ __('privacy.expires') }}: {{ $export->expires_at->format('d/m/Y H:i') }}</p><a class="btn btn-outline-primary" href="{{ $links[$export->public_id] }}">{{ __('privacy.download') }}</a></div>
@endforeach</section>
@endif
</div></div>
@endsection
