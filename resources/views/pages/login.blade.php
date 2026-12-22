@extends('layouts.marketing')
@section('seo-prefix', 'login')

@section('content')
<section class="marketing-login-page" aria-labelledby="login-title">
    <div class="container">
        <a class="login-back" href="{{ route('locale.home', ['locale' => app()->getLocale()]) }}"><x-marketing.icon name="arrow" />{{ __('login.back') }}</a>
        <div class="login-shell">
            <div class="login-brand-panel">
                <a class="brand" href="{{ route('locale.home', ['locale' => app()->getLocale()]) }}">@include('partials.brand')</a>
                <div class="login-brand-panel__copy"><h2>{{ __('login.panel_title') }}</h2><p>{{ __('login.panel_copy') }}</p><ul>@foreach(__('login.panel_points') as $point)<li><x-marketing.icon name="check" />{{ $point }}</li>@endforeach</ul></div>
                <div class="login-brand-panel__note"><p>{{ __('login.panel_note') }}</p></div>
                <x-marketing.icon name="leaf" class="login-brand-panel__leaf" />
            </div>
            <div class="login-card">
                <p class="marketing-eyebrow">{{ __('login.eyebrow') }}</p><h1 id="login-title">{{ __('login.welcome') }}</h1><p class="login-card__intro">{{ __('access.login_copy') }}</p>
                <div class="login-preview-notice" id="login-preview-notice"><strong>{{ __('access.login_notice') }}</strong><p>{{ __('access.login_notice_copy') }}</p></div>
                @if(session('status'))<div class="alert alert-info" role="status">{{ session('status') }}</div>@endif
                @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                <form action="{{ route('auth.login', ['locale' => app()->getLocale()]) }}" method="post" data-access-form aria-describedby="login-preview-notice">@csrf
                    <div class="mb-4"><label class="form-label" for="login-email">{{ __('login.email') }}</label><input class="form-control" type="email" id="login-email" name="email" value="{{ old('email') }}" required maxlength="180" autocomplete="username" inputmode="email" autocapitalize="off" spellcheck="false" placeholder="{{ __('login.email_placeholder') }}"></div>
                    <div class="mb-3"><label class="form-label" for="login-password">{{ __('login.password') }}</label><div class="login-password-field"><input class="form-control" type="password" id="login-password" name="password" required maxlength="256" autocomplete="current-password" placeholder="{{ __('login.password_placeholder') }}"><button class="login-password-toggle" type="button" data-password-toggle aria-controls="login-password" aria-pressed="false" aria-label="{{ __('login.show_label') }}" data-show="{{ __('login.show') }}" data-hide="{{ __('login.hide') }}" data-show-label="{{ __('login.show_label') }}" data-hide-label="{{ __('login.hide_label') }}">{{ __('login.show') }}</button></div></div>
                    <div class="login-form-options"><div class="form-check"><input class="form-check-input" type="checkbox" id="login-remember" name="remember" value="1"><label class="form-check-label" for="login-remember">{{ __('login.remember') }}</label></div><a href="{{ route('identity.password.request',['locale'=>app()->getLocale()]) }}">{{ __('login.forgot') }}</a></div>
                    <button class="btn btn-primary login-submit" type="submit" data-login-submit>{{ __('login.submit') }} <x-marketing.icon name="arrow" /></button>
                    <p class="login-feedback d-none" data-login-feedback role="status" tabindex="-1"></p>

                </form>
                <p class="login-register">{{ __('login.no_account') }} <a href="#registration-info">{{ __('login.register') }}</a></p>
                <div class="login-help">
                    <details id="password-help"><summary>{{ __('login.forgot_title') }}</summary><p>{{ __('access.forgot_notice') }}</p></details>
                    <details id="registration-info"><summary>{{ __('login.register_title') }}</summary><p>{{ __('access.register_notice') }}</p><a href="{{ route('locale.home', ['locale' => app()->getLocale()]) }}#early-access">{{ __('login.access') }} <x-marketing.icon name="arrow" /></a></details>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
