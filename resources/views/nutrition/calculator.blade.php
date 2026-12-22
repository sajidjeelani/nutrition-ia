@extends('access.layout')
@section('workspace-title', __('ciqual.calculator'))
@section('access-content')
<div class="mb-4">
    <p class="text-secondary mb-1">{{ __('ciqual.tools') }}</p>
    <h1>{{ __('ciqual.calculator') }}</h1>
    <p class="text-secondary mb-0">{{ __('ciqual.intro') }}</p>
</div>
@if (!$dataset)
    <p class="alert alert-info" role="status">{{ __('ciqual.unavailable') }}</p>
@else
    @include('nutrition.source')
    @if ($message)
        <p class="alert alert-warning" role="alert">{{ $message }}</p>
    @endif
    <form method="post" action="{{ route('clinical.nutrition.calculate', ['locale' => app()->getLocale()]) }}">
        @csrf
        <input type="hidden" name="dataset" value="{{ $dataset->id }}">
        <div class="row g-4">
            <div class="col-12 col-xl-6">
                <section class="card p-3 p-md-4" aria-labelledby="ciqual-search-title">
                    <h2 id="ciqual-search-title" class="h4">{{ __('ciqual.search_title') }}</h2>
                    <label for="ciqual-query" class="form-label">{{ __('ciqual.query') }}</label>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <input class="form-control flex-grow-1" id="ciqual-query" name="q" type="search" maxlength="100" value="{{ $query }}">
                        <button class="btn btn-outline-primary" name="action" value="search" formnovalidate>{{ __('ciqual.search') }}</button>
                    </div>
                    @if ($results->isEmpty())
                        <p class="text-secondary mb-0" role="status">{{ __($query === '' ? 'ciqual.empty_search' : 'ciqual.no_results') }}</p>
                    @else
                        <ul class="list-group list-group-flush">
                            @foreach ($results as $food)
                                <li class="list-group-item px-0 py-3 d-flex flex-wrap justify-content-between gap-2 align-items-start">
                                    <div class="text-break">
                                        <a class="fw-semibold" href="{{ route('clinical.nutrition.food', ['locale' => app()->getLocale(), 'version' => $dataset->version, 'food' => $food->source_code]) }}">{{ $catalog->label($food) }}</a>
                                        <div class="small text-secondary">{{ $catalog->label($food, 'group') }} · {{ __('ciqual.food_code', ['code' => $food->source_code]) }}</div>
                                    </div>
                                    <button class="btn btn-sm btn-outline-primary" name="pick" value="{{ $food->source_code }}" aria-label="{{ __('ciqual.add_food', ['food' => $catalog->label($food)]) }}" formnovalidate>{{ __('ciqual.add') }}</button>
                                </li>
                            @endforeach
                        </ul>
                        @if ($results->count() === 25)
                            <p class="small text-secondary mt-3 mb-0">{{ __('ciqual.results_limit') }}</p>
                        @endif
                    @endif
                </section>
            </div>
            <div class="col-12 col-xl-6">
                <section class="card p-3 p-md-4" aria-labelledby="ciqual-ingredients">
                    <h2 id="ciqual-ingredients" class="h4">{{ __('ciqual.ingredients') }}</h2>
                    @if ($items === [])
                        <p class="mb-0 text-secondary">{{ __('ciqual.empty_ingredients') }}</p>
                    @else
                        <p id="ciqual-grams-help" class="small text-secondary">{{ __('ciqual.grams_help') }}</p>
                        @foreach ($items as $index => $item)
                            @php($food = $foods[$item['food']])
                            <div class="border-top pt-3 mb-3">
                                <div class="fw-semibold text-break mb-2">{{ $catalog->label($food) }}</div>
                                <input type="hidden" name="items[{{ $index }}][food]" value="{{ $item['food'] }}">
                                <div class="row g-2 align-items-end">
                                    <div class="col-12 col-sm">
                                        <label class="form-label" for="ciqual-grams-{{ $index }}">{{ __('ciqual.grams') }}<span class="visually-hidden"> · {{ $catalog->label($food) }}</span></label>
                                        <input class="form-control" id="ciqual-grams-{{ $index }}" name="items[{{ $index }}][grams]" inputmode="decimal" maxlength="8" value="{{ $item['grams'] ?? '' }}" aria-describedby="ciqual-grams-help" required>
                                    </div>
                                    <div class="col-12 col-sm-auto">
                                        <button class="btn btn-outline-secondary" name="remove" value="{{ $item['food'] }}" aria-label="{{ __('ciqual.remove_food', ['food' => $catalog->label($food)]) }}" formnovalidate>{{ __('ciqual.remove') }}</button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                        <button class="btn btn-primary" name="action" value="calculate">{{ __('ciqual.calculate') }}</button>
                        @if ($totals !== null)
                            <button class="btn btn-outline-primary ms-2" type="button" data-bs-toggle="modal" data-bs-target="#ciqual-results">{{ __('ciqual.view_results') }}</button>
                        @endif
                    @endif
                </section>
            </div>
        </div>
    </form>
    @if ($totals !== null)
        <div class="modal fade" id="ciqual-results" tabindex="-1" aria-labelledby="ciqual-totals" aria-modal="true" role="dialog" data-ciqual-results-modal>
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 id="ciqual-totals" class="modal-title h4 mb-0">{{ __('ciqual.totals') }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('ciqual.close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-secondary">{{ __('ciqual.coverage_help') }}</p>
                        @php($rows = collect($totals)->map(fn ($row) => (object) $row))
                        @include('nutrition.values', ['rows' => $rows->where('key_nutrient', true), 'calculated' => true, 'caption' => __('ciqual.key')])
                        @if ($rows->where('key_nutrient', false)->isNotEmpty())
                            <details class="mt-3">
                                <summary class="fw-semibold">{{ __('ciqual.other') }}</summary>
                                @include('nutrition.values', ['rows' => $rows->where('key_nutrient', false), 'calculated' => true, 'caption' => __('ciqual.other')])
                            </details>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">{{ __('ciqual.close') }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endif
@endsection
