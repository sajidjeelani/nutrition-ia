<header class="site-header">
    <nav {{ $attributes->class(['navbar', 'navbar-expand-md', 'container']) }} aria-label="{{ __('ui.main_nav') }}">
        <a class="navbar-brand brand" href="{{ route('ui-kit', ['locale' => app()->getLocale()]) }}">@include('partials.brand')</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#site-navigation" aria-controls="site-navigation" aria-expanded="false" aria-label="{{ __('ui.toggle_nav') }}"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="site-navigation">
            <div class="navbar-nav ms-auto align-items-md-center gap-md-3">
                <a class="nav-link" href="#navigation-kit">{{ __('ui.nav_navigation') }}</a>
                <a class="nav-link" href="#components-kit">{{ __('ui.nav_components') }}</a>
                <a class="nav-link" href="#forms-kit">{{ __('ui.nav_forms') }}</a>
                <a class="nav-link" href="#data-kit">{{ __('ui.nav_data') }}</a>
                <div class="language-switch" role="group" aria-label="{{ __('ui.language') }}">
                    @foreach(config('localization.supported') as $code => $language)
                        <a href="{{ \App\Support\LocaleUrl::for(request(), $code) }}" lang="{{ $code }}" hreflang="{{ $code }}" aria-label="{{ $language['label'] }}" @if(app()->getLocale() === $code) aria-current="true" @endif>{{ $language['short'] }}</a>
                    @endforeach
                </div>
            </div>
        </div>
    </nav>
</header>
