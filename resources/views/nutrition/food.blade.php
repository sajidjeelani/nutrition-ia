@extends('access.layout')
@section('workspace-title', $catalog->label($entry))
@section('access-content')
<a href="{{ route('clinical.nutrition.index', ['locale' => app()->getLocale()]) }}">{{ __('ciqual.back') }}</a>
<div class="mt-3 mb-4">
    <h1 class="text-break">{{ $catalog->label($entry) }}</h1>
    <p class="text-secondary mb-0">{{ $catalog->label($entry, 'group') }} · {{ __('ciqual.food_code', ['code' => $entry->source_code]) }}</p>
</div>
@include('nutrition.source')
<section class="card p-3 p-md-4" aria-labelledby="ciqual-basis">
    <h2 class="h4" id="ciqual-basis">{{ __('ciqual.per_grams', ['grams' => $dataset->basis_grams]) }}</h2>
    @include('nutrition.values', ['rows' => $values->where('key_nutrient', true), 'calculated' => false, 'caption' => __('ciqual.key')])
    @if ($values->where('key_nutrient', false)->isNotEmpty())
        <details class="mt-3">
            <summary class="fw-semibold">{{ __('ciqual.other') }}</summary>
            @include('nutrition.values', ['rows' => $values->where('key_nutrient', false), 'calculated' => false, 'caption' => __('ciqual.other')])
        </details>
    @endif
</section>
@endsection
