@if((int) config('mfa.trusted_device_days') > 0)
<div class="form-check mt-3">
<input class="form-check-input" type="checkbox" id="trust-device" name="trust_device" value="1" checked>
<label class="form-check-label" for="trust-device">{{ __('identity.trust_device', ['days' => (int) config('mfa.trusted_device_days')]) }}</label>
<div class="form-text">{{ __('identity.trust_device_help') }}</div>
</div>
@endif
