<footer class="marketing-footer">
    <div class="container">
        <div class="marketing-footer__grid">
            <div class="marketing-footer__brand">
                <a class="brand" href="{{ route('locale.home', ['locale' => app()->getLocale()]) }}">@include('partials.brand')</a>
                <p>{{ __('marketing.footer_copy') }}</p>
                <span class="marketing-footer__positioning">{{ __('marketing.france_positioning') }}</span>
            </div>
            <nav aria-label="{{ __('marketing.footer_product') }}"><h2>{{ __('marketing.footer_product') }}</h2>@foreach(['marketing.features' => 'features', 'marketing.how' => 'how', 'marketing.pricing' => 'pricing'] as $name => $key)<a href="{{ route($name, ['locale' => app()->getLocale()]) }}">{{ __('marketing.'.$key) }}</a>@endforeach</nav>
            <nav aria-label="{{ __('marketing.footer_company') }}"><h2>{{ __('marketing.footer_company') }}</h2><a href="{{ route('locale.home', ['locale' => app()->getLocale()]) }}#assistant">{{ __('marketing.vision') }}</a><a href="{{ route('locale.home', ['locale' => app()->getLocale()]) }}#early-access">{{ __('marketing.contact') }}</a><a href="{{ route('locale.home', ['locale' => app()->getLocale()]) }}#early-access">{{ __('marketing.demo') }}</a><a href="{{ route('marketing.login', ['locale' => app()->getLocale()]) }}">{{ __('marketing.login') }}</a></nav>
            <nav aria-label="{{ __('marketing.footer_legal') }}"><h2>{{ __('marketing.footer_legal') }}</h2><a href="#legal-information">{{ __('marketing.privacy') }}</a><a href="#legal-information">{{ __('marketing.terms') }}</a><a href="#legal-information">{{ __('marketing.legal') }}</a></nav>
        </div>
        <div class="marketing-footer__bottom"><span>© {{ date('Y') }} {{ __('marketing.footer_note') }}</span><x-ui.language-switcher /></div>
        <div class="marketing-placeholders">
            <details id="legal-information"><summary>{{ __('marketing.legal_title') }}</summary><p>{{ __('marketing.legal_copy') }}</p></details>
        </div>
    </div>
</footer>

