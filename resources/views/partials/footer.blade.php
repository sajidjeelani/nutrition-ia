<footer class="site-footer">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <a class="brand" href="{{ route('ui-kit', ['locale' => app()->getLocale()]) }}">@include('partials.brand')</a>
        <p class="mb-0 small">{{ __('ui.footer') }}</p>
        <span class="version-label">{{ __('ui.version') }}</span>
    </div>
</footer>
