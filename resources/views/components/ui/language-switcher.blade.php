<div {{ $attributes->class(['language-switch']) }} role="group" aria-label="{{ __('ui.language') }}">
    @foreach(config('localization.supported') as $code => $language)
        <a href="{{ \App\Support\LocaleUrl::for(request(), $code) }}" lang="{{ $code }}" hreflang="{{ $code }}" aria-label="{{ $language['label'] }}" @if(app()->getLocale() === $code) aria-current="true" @endif>{{ $language['short'] }}</a>
    @endforeach
</div>
