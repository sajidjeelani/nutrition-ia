@extends('identity.layout')
@section('heading',__('identity.recovery'))
@section('security-content')
<p>{{ __('identity.codes_copy') }}</p><div class="row g-2 my-3">@foreach($codes as $code)<div class="col-12 col-sm-6"><code class="d-block p-2 border rounded text-break">{{ $code }}</code></div>@endforeach</div>
<form method="post" action="{{ route('identity.mfa.acknowledge',['locale'=>app()->getLocale()]) }}">@csrf<div class="form-check my-4"><input class="form-check-input" type="checkbox" id="saved-codes" name="acknowledged" value="1" required><label class="form-check-label" for="saved-codes">{{ __('identity.saved_codes') }}</label></div><button type="submit" class="btn btn-primary">{{ __('identity.continue') }}</button></form>
@endsection
