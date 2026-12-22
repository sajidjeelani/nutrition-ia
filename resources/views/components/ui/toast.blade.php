@props(['id', 'title', 'variant' => 'success'])
<div id="{{ $id }}" class="toast ui-toast" role="status" aria-live="polite" aria-atomic="true" data-bs-delay="4500">
    <div class="toast-header"><span class="ui-toast__mark ui-toast__mark--{{ $variant }}" aria-hidden="true">✳</span><strong class="me-auto">{{ $title }}</strong><small>{{ __('ui.just_now') }}</small><button type="button" class="btn-close ms-2" data-bs-dismiss="toast" aria-label="{{ __('ui.dismiss') }}"></button></div>
    <div class="toast-body">{{ $slot }}</div>
</div>
