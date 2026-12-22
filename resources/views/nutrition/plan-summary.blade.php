<section class="card p-3 p-md-4 mt-4" aria-label="{{ __('plan_nutrition.title') }}" data-plan-composition>
    <h2 class="h4">{{ __('plan_nutrition.title') }}</h2>
    @include('nutrition.plan-totals', ['summary' => $composition, 'full' => isset($composition['days'])])
    @foreach($composition['releases'] ?? [] as $release)
        <p class="small text-secondary">{{ $release['attribution'] }}</p>
    @endforeach
    @if(!empty($composition['days']))
        <details>
            <summary>{{ __('plan_nutrition.by_day') }}</summary>
            @foreach($composition['days'] as $day)
                <section class="mt-3 border-top pt-3">
                    <h3 class="h5">{{ __('plan_nutrition.day', ['number' => $day['number']]) }}</h3>
                    @include('nutrition.plan-totals', ['summary' => $day['summary'], 'full' => false, 'showWarning' => false])
                    @foreach($day['meals'] as $meal)
                        <section class="mt-3">
                            <h4 class="h6">{{ $meal['title'] }}</h4>
                            @include('nutrition.plan-totals', ['summary' => $meal['summary'], 'full' => true, 'showWarning' => false])
                        </section>
                    @endforeach
                </section>
            @endforeach
        </details>
    @endif
</section>
