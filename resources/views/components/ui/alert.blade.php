@props(['variant' => 'info', 'dismissible' => false, 'title' => null])
<div {{ $attributes->class(['alert', 'alert-'.$variant, 'alert-dismissible' => $dismissible, 'ui-alert']) }} role="{{ $variant === 'danger' ? 'alert' : 'status' }}">
    <div>@if($title)<strong>{{ $title }}</strong>@endif{{ $slot }}</div>
    @if($dismissible)<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('ui.dismiss') }}"></button>@endif
</div>
