@extends($staff ? 'access.layout' : 'portal.layout')
@section($staff ? 'access-content' : 'portal-content')
<section class="card p-4 mx-auto" style="max-width:36rem"><h1 class="h3">{{ __('privacy.fresh_title') }}</h1><p class="text-secondary">{{ __('privacy.fresh_copy') }}</p><form method="post" action="{{ route($staff?'practice.privacy.confirm.store':'patient.privacy.confirm.store',['locale'=>app()->getLocale()]) }}" class="d-grid gap-3">@csrf<div><label class="form-label" for="privacy-password">{{ __('privacy.password') }}</label><input class="form-control" id="privacy-password" name="current_password" type="password" autocomplete="current-password" maxlength="256" required></div><button class="btn btn-primary">{{ __('privacy.confirm_password') }}</button></form></section>
@endsection
