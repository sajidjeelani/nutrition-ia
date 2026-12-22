@props(['kicker', 'title', 'description', 'secondaryRoute' => null, 'secondaryLabel' => null])
<section {{ $attributes->class(['marketing-page-hero', 'marketing-page-hero--centered' => $slot->isEmpty()]) }} aria-labelledby="page-title">
    <div class="container"><div class="marketing-page-hero__grid">
        <div><p class="marketing-eyebrow">{{ $kicker }}</p><h1 id="page-title">{{ $title }}</h1><p class="marketing-page-lead">{{ $description }}</p>
            <div class="marketing-actions"><a class="btn btn-primary" href="{{ route('locale.home', ['locale' => app()->getLocale()]) }}#early-access">{{ __('marketing_pages.shared.demo') }} <x-marketing.icon name="arrow" /></a>@if($secondaryRoute)<a class="btn btn-outline-primary" href="{{ route($secondaryRoute, ['locale' => app()->getLocale()]) }}">{{ $secondaryLabel }}</a>@endif</div>
            <span class="marketing-page-status"><i aria-hidden="true"></i>{{ __('marketing_pages.shared.planned') }}</span>
        </div>
        @unless($slot->isEmpty())<div class="marketing-page-hero__visual">{{ $slot }}</div>@endunless
    </div></div>
</section>

