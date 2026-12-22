<section class="card p-4 mb-4 portal-access-panel"><h2 class="h4">{{ __('portal.access') }}</h2><p><span class="badge text-bg-light">{{ __('portal.states.'.$patient->portal_status) }}</span></p>
@if(isset($invitationUrl))<div class="alert alert-info" role="status"><strong>{{ __('portal.development_link') }}</strong><p>{{ __('portal.no_email') }}</p><label class="form-label" for="invitation-url">{{ __('portal.activation_link') }}</label><input class="form-control" id="invitation-url" value="{{ $invitationUrl }}" readonly><p class="small mt-2 mb-0">{{ __('portal.expires',['hours'=>config('patient-portal.invitation_hours')]) }}</p></div>@endif
@if($patient->portal_status === 'closed')
<p class="alert alert-info mb-0" role="status">{{ __('privacy.closed_boundary') }}</p>
@elseif(!$patient->user_id && !$patient->archived_at)
<form method="post" action="{{ route('portal.invite',['locale'=>app()->getLocale(),'patient'=>$patient]) }}" data-access-form>@csrf
<p>{{ __('portal.confirm_email') }}</p><div class="row g-3 mb-3"><div class="col-12 col-lg-6"><label for="portal-email" class="form-label">{{ __('access.email') }}</label><input class="form-control" id="portal-email" name="email" type="email" required maxlength="180" value="{{ old('email',$patient->email) }}"></div><div class="col-12 col-lg-6"><label for="portal-email-confirm" class="form-label">{{ __('portal.email_confirmation') }}</label><input class="form-control" id="portal-email-confirm" name="email_confirmation" type="email" required maxlength="180" value="{{ old('email_confirmation') }}"></div></div>
<button class="btn btn-primary" data-access-submit>{{ __('portal.'.($patient->portal_status==='invited'?'new_invitation':'invite')) }}</button></form>
@endif
@if(!$patient->archived_at && $patient->portal_status !== 'closed' && (($patient->portal_status === 'invited' && !$patient->user_id) || ($patient->user_id && in_array($patient->portal_status, ['active', 'suspended', 'disabled'], true))))
<form class="mt-3" method="post" action="{{ route('portal.update',['locale'=>app()->getLocale(),'patient'=>$patient]) }}" data-access-form>@csrf @method('PUT')
@php($action=$patient->user_id?($patient->portal_status==='active'?'suspend':'reactivate'):'revoke')
<input type="hidden" name="action" value="{{ $action }}"><button class="btn btn-outline-primary" data-access-submit>{{ __('portal.'.$action) }}</button></form>@endif
</section>
