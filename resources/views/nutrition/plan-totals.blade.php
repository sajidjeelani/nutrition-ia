@if($summary)
    <p class="small mb-2">{{ __('plan_nutrition.coverage', ['matched' => $summary['matched'], 'count' => $summary['count']]) }}</p>
    @if(($showWarning ?? true) && $summary['coverage'] !== 'complete')
        <p class="alert {{ $summary['matched'] === 0 ? 'alert-info' : 'alert-warning' }} py-2">{{ $summary['matched'] === 0 ? __('plan_nutrition.no_matches') : __('plan_nutrition.incomplete') }}</p>
    @endif
    @foreach($summary['releases'] as $release)
        <p class="small fw-semibold mb-2">{{ __('plan_nutrition.release', ['version' => $release['version']]) }}</p>
        <dl class="row g-2 mb-3">
        @foreach($release['totals'] as $row)
            @continue(!$row['summary_key'])
            <div class="col-6 col-md-4 col-xl">
                <dt>{{ __('plan_nutrition.nutrients.'.$row['summary_key']) }}</dt>
                <dd class="mb-0" data-plan-nutrient="{{ $row['summary_key'] }}">
                    @if($row['known_total'] !== null)
                        {{ app()->getLocale() === 'fr' ? str_replace('.', ',', $row['known_total']) : $row['known_total'] }} {{ $row['unit'] }}
                    @endif
                    <span class="d-block small text-secondary">{{ __('plan_nutrition.states.'.$row['coverage']) }}</span>
                </dd>
            </div>
        @endforeach
        </dl>
        @if($full ?? false)
            <details class="mb-3">
                <summary>{{ __('plan_nutrition.full') }}</summary>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th scope="col">{{ __('plan_nutrition.nutrient') }}</th><th scope="col">{{ __('plan_nutrition.known_total') }}</th><th scope="col">{{ __('plan_nutrition.status') }}</th></tr></thead>
                        <tbody>
                        @foreach($release['totals'] as $row)
                            <tr>
                                <th scope="row">{{ app()->getLocale() === 'en' ? ($row['name_en'] ?? $row['name_fr']) : $row['name_fr'] }}</th>
                                <td>{{ $row['known_total'] === null ? '—' : (app()->getLocale() === 'fr' ? str_replace('.', ',', $row['known_total']) : $row['known_total']).' '.$row['unit'] }}</td>
                                <td>{{ __('plan_nutrition.states.'.$row['coverage']) }} · {{ __('plan_nutrition.quantified', ['known' => $row['quantified'], 'count' => $summary['count']]) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @endif
    @endforeach
@else
    <p class="small text-secondary mb-0">{{ __('plan_nutrition.legacy') }}</p>
@endif
