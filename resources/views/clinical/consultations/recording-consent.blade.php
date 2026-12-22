@php($consentService=app(\App\Services\Clinical\RecordingConsent::class))
@php($recordingConsent=$consentService->current($record))
<section class="card p-4 mb-4" aria-labelledby="recording-consent-title">
<h2 class="h5" id="recording-consent-title">{{ __('security.recording_title') }}</h2>
<p class="text-muted">{{ __('security.recording_copy') }}</p>
<p role="status"><strong>{{ __('security.'.($recordingConsent?->status ?? 'not_recorded')) }}</strong>
@if($recordingConsent)<span class="d-block small text-muted">{{ __('security.recorded_reference',['time'=>$recordingConsent->recorded_at->format('Y-m-d H:i'), 'actor'=>$recordingConsent->recorded_by_user_id]) }}</span>@if($recordingConsent->withdrawn_at)<span class="d-block small text-muted">{{ __('security.withdrawn_at',['time'=>$recordingConsent->withdrawn_at->format('Y-m-d H:i')]) }}</span>@endif @endif</p>
@if(session('security_status'))<p class="alert alert-success" role="status">{{ session('security_status') }}</p>@endif
@if(!in_array($record->status,['completed','cancelled']))
<form method="post" action="{{ route('clinical.consultations.consent',['locale'=>app()->getLocale(),'consultation'=>$record]) }}">@csrf
@if($consentService->allowed($record))<button class="btn btn-outline-danger" name="action" value="withdraw">{{ __('security.withdraw') }}</button>
@else<div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="acknowledgement" value="1" id="recording-acknowledgement" required><label class="form-check-label" for="recording-acknowledgement">{{ __('security.acknowledgement') }}</label></div><button class="btn btn-primary" name="action" value="obtain">{{ __('security.obtain') }}</button>@endif
</form>@endif
<p class="small text-muted mt-3 mb-0">{{ __('security.recording_limits') }}</p>
</section>
