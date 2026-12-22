@extends('access.layout')
@section('access-content')
@php($canOwn = auth()->user()->can('ownership'))
<div class="workspace-page-heading"><div><h1>{{ __('access.team') }}</h1><p>{{ __('access.team_copy') }}</p></div></div>
@isset($invitationUrl)
<div class="alert alert-warning access-dev-link" role="status"><strong>{{ __('team.dev_title') }}</strong><p class="mb-2">{{ __('team.dev_copy') }}</p>
<label class="form-label" for="invitation-url">{{ __('team.link_label') }}</label><input class="form-control" id="invitation-url" value="{{ $invitationUrl }}" readonly></div>
@endisset
<div class="card p-4 mb-4"><h2 class="h4 mb-4">{{ __('access.members') }}</h2><div class="access-members">@foreach($members as $member)
<div class="access-member"><div class="access-member__identity"><x-ui.avatar :name="$member->user->name" size="sm"/><div><strong>{{ $member->user->name }}</strong><span>{{ $member->user->email }}</span><small>{{ $profiles->get($member->user_id)?->profession??__('access.no_profile') }}</small></div></div>
@if(($member->role!=='owner')||$canOwn)<form method="post" action="{{ route('team.update',['locale'=>app()->getLocale(),'membership'=>$member]) }}" data-access-form>@csrf @method('PUT')
<div><label class="form-label" for="role-{{ $member->id }}">{{ __('access.role') }}</label><select class="form-select" id="role-{{ $member->id }}" name="role">@foreach(['owner','admin','practitioner'] as $role)@if($role!=='owner'||$canOwn)<option value="{{ $role }}" @selected($member->role===$role)>{{ __('access.'.$role) }}</option>@endif @endforeach</select></div>
<div><label class="form-label" for="status-{{ $member->id }}">{{ __('access.status') }}</label><select class="form-select" id="status-{{ $member->id }}" name="status">@foreach(['active','suspended','invited'] as $status)<option value="{{ $status }}" @selected($member->status===$status)>{{ __('access.'.$status) }}</option>@endforeach</select></div><button class="btn btn-outline-primary" data-access-submit>{{ __('access.save') }}</button></form>
@else<p class="mb-0">{{ __('access.'.$member->role) }} · {{ __('access.'.$member->status) }}</p>@endif</div>
@endforeach</div></div>

<section class="card p-4 mb-4" aria-labelledby="invitations-heading"><h2 class="h4 mb-4" id="invitations-heading">{{ __('team.pending') }}</h2>
@forelse($invitations as $invitation)
@php($status = $invitation->displayStatus())
<div class="access-member access-invitation"><div class="access-member__identity"><x-ui.avatar :name="$invitation->name" size="sm"/><div><strong>{{ $invitation->name }}</strong><span>{{ $invitation->email }}</span>
<small class="access-invitation__meta">{{ __('access.'.$invitation->role) }}<span class="badge {{ $status === 'pending' ? 'text-bg-primary' : 'text-bg-light' }}">{{ __('team.status_'.$status) }}</span>{{ __($status === 'expired' ? 'team.expired_on' : 'team.expires', ['date' => $invitation->expires_at->locale(app()->getLocale())->isoFormat('LLL')]) }}</small></div></div>
@if($invitation->role !== 'owner' || $canOwn)<div class="access-invitation__actions">
@if($status === 'pending')<form method="post" action="{{ route('team.invitations.revoke',['locale'=>app()->getLocale(),'invitation'=>$invitation->public_id]) }}" data-access-form>@csrf<button class="btn btn-outline-danger" data-access-submit>{{ __('team.revoke') }}</button></form>@endif
@if($onboarding !== 'unavailable')<form method="post" action="{{ route('team.invitations.reissue',['locale'=>app()->getLocale(),'invitation'=>$invitation->public_id]) }}" data-access-form>@csrf<button class="btn btn-outline-primary" data-access-submit>{{ __($onboarding === 'email' ? 'team.reissue_email' : 'team.reissue_link') }}</button></form>@endif
</div>@endif</div>
@empty
<p class="text-secondary mb-0">{{ __('team.none') }}</p>
@endforelse
</section>

@if($onboarding === 'unavailable')
<section class="card p-4 mb-4" aria-labelledby="invite-heading"><h2 class="h4" id="invite-heading">{{ __('team.unavailable_title') }}</h2><p class="mb-0 text-secondary">{{ __('team.unavailable') }}</p></section>
@else
<form class="card p-4 mb-4" method="post" action="{{ route('team.invitations.store',['locale'=>app()->getLocale()]) }}" data-access-form aria-labelledby="invite-heading">@csrf
<h2 class="h4" id="invite-heading">{{ __('team.invite') }}</h2><p class="text-secondary">{{ __('team.invite_copy',['hours'=>config('team.invitation_hours')]) }}</p><div class="row g-4">
<div class="col-12 col-md-6"><label class="form-label" for="invite-name">{{ __('access.name') }}</label><input class="form-control" id="invite-name" name="name" value="{{ old('name') }}" required maxlength="120"></div>
<div class="col-12 col-md-6"><label class="form-label" for="invite-email">{{ __('access.email') }}</label><input class="form-control" id="invite-email" name="email" type="email" value="{{ old('email') }}" required maxlength="180" autocomplete="off"></div>
<div class="col-12 col-md-6"><label class="form-label" for="invite-role">{{ __('access.role') }}</label><select class="form-select" id="invite-role" name="role">@foreach(['practitioner','admin','owner'] as $role)@if($role!=='owner'||$canOwn)<option value="{{ $role }}" @selected(old('role','practitioner')===$role)>{{ __('access.'.$role) }}</option>@endif @endforeach</select></div>
<div class="col-12 col-md-6"><label class="form-label" for="invite-locale">{{ __('team.invitation_locale') }}</label><select class="form-select" id="invite-locale" name="locale">@foreach(config('localization.supported') as $code=>$language)<option value="{{ $code }}" @selected(old('locale',app()->getLocale())===$code)>{{ $language['label'] }}</option>@endforeach</select></div>
<div class="col-12 col-md-6"><label class="form-label" for="invite-profession">{{ __('access.profession') }}</label><input class="form-control" id="invite-profession" name="profession" value="{{ old('profession') }}" maxlength="180"></div>
<div class="col-12 col-md-6"><label class="form-label" for="invite-registration">{{ __('team.registration_number') }}</label><input class="form-control" id="invite-registration" name="registration_number" value="{{ old('registration_number') }}" maxlength="80"></div>
</div><button class="btn btn-primary align-self-start mt-4" data-access-submit>{{ __('team.invite_button') }}</button></form>
@endif

@if(app()->environment(['local','testing']))
<form class="card p-4" method="post" action="{{ route('team.create',['locale'=>app()->getLocale()]) }}" data-access-form>@csrf
<h2 class="h4">{{ __('access.add') }}</h2><p class="text-secondary"><strong>{{ __('access.onboarding') }}</strong> — {{ __('access.onboarding_copy') }}</p><div class="row g-4">
@foreach(['name','email','password','profession'] as $name)<div class="col-12 col-md-6"><label class="form-label" for="member-{{ $name }}">{{ __('access.'.($name==='password'?'temporary':$name)) }}</label><input class="form-control" id="member-{{ $name }}" name="{{ $name }}" type="{{ $name==='password'?'password':($name==='email'?'email':'text') }}" @if($name!=='password') value="{{ old($name) }}" @endif @if($name!=='profession') required @endif maxlength="{{ $name==='name'?'120':($name==='password'?'128':'180') }}" @if($name==='password') minlength="12" autocomplete="new-password" aria-describedby="member-password-hint" @endif></div>@endforeach
<div class="col-12 col-md-6"><label class="form-label" for="member-role">{{ __('access.role') }}</label><select class="form-select" id="member-role" name="role">@foreach(['practitioner','admin','owner'] as $role)@if($role!=='owner'||$canOwn)<option value="{{ $role }}" @selected(old('role','practitioner')===$role)>{{ __('access.'.$role) }}</option>@endif @endforeach</select></div><div class="col-12 col-md-6"><label class="form-label" for="member-locale">{{ __('access.locale') }}</label><select class="form-select" id="member-locale" name="locale">@foreach(config('localization.supported') as $code=>$language)<option value="{{ $code }}" @selected(old('locale',app()->getLocale())===$code)>{{ $language['label'] }}</option>@endforeach</select></div>
</div><p class="small text-secondary mt-3" id="member-password-hint">{{ __('access.password_hint') }}</p><button class="btn btn-primary align-self-start" data-access-submit>{{ __('access.add') }}</button></form>
@endif
@endsection
