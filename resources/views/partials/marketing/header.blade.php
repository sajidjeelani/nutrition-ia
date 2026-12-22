<header class="marketing-header">
    <nav class="navbar navbar-expand-xl container marketing-nav" aria-label="{{ __('marketing.nav_label') }}">
        <a class="brand navbar-brand" href="{{ route('locale.home', ['locale' => app()->getLocale()]) }}" aria-label="{{ __('ui.brand') }}">@include('partials.brand')</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#marketing-navigation" aria-controls="marketing-navigation" aria-expanded="false" aria-label="{{ __('marketing.menu') }}"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="marketing-navigation">
            <div class="navbar-nav mx-xl-auto">
                @foreach(['marketing.features' => 'features', 'marketing.how' => 'how', 'marketing.pricing' => 'pricing'] as $name => $key)
                    <a class="nav-link {{ request()->routeIs($name) ? 'is-active' : '' }}" href="{{ route($name, ['locale' => app()->getLocale()]) }}" @if(request()->routeIs($name)) aria-current="page" @endif>{{ __('marketing.'.$key) }}</a>
                @endforeach
                <a class="nav-link" href="{{ route('locale.home', ['locale' => app()->getLocale()]) }}#early-access">{{ __('marketing.contact') }}</a>
            </div>
            <div class="marketing-nav__actions">
                <x-ui.language-switcher />
                <a class="marketing-login" href="{{ route('marketing.login', ['locale' => app()->getLocale()]) }}" @if(request()->routeIs('marketing.login')) aria-current="page" @endif>{{ __('marketing.login') }}</a>
                <a class="btn btn-primary" href="{{ route('locale.home', ['locale' => app()->getLocale()]) }}#early-access">{{ __('marketing.demo') }} <x-marketing.icon name="arrow" /></a>
            </div>
        </div>
    </nav>
</header>

