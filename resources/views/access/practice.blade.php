@extends('access.layout')
@section('access-content')
<div class="workspace-page-heading"><div><h1>{{ __('access.practice') }}</h1><p>{{ __('access.practice_copy') }}</p></div></div>
<form class="card p-4 access-settings" method="post" action="{{ route('practice.update',['locale'=>app()->getLocale()]) }}" data-access-form>@csrf @method('PUT')
<label class="form-label" for="practice-name">{{ __('access.practice_name') }}</label><input class="form-control mb-4" id="practice-name" name="name" value="{{ old('name',$practice->name) }}" required maxlength="180">
<label class="form-label" for="practice-locale">{{ __('access.default_locale') }}</label><select class="form-select mb-4" id="practice-locale" name="default_locale">@foreach(config('localization.supported') as $code=>$language)<option value="{{ $code }}" @selected(old('default_locale',$practice->default_locale)===$code)>{{ $language['label'] }}</option>@endforeach</select>
<label class="form-label" for="practice-timezone">{{ __('access.timezone') }}</label><input class="form-control mb-4" id="practice-timezone" name="timezone" value="{{ old('timezone',$practice->timezone) }}" required list="timezones"><datalist id="timezones"><option value="Europe/Paris"><option value="Europe/London"><option value="UTC"></datalist><button class="btn btn-primary" data-access-submit>{{ __('access.save') }}</button></form>
@endsection
