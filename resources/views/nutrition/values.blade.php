@if ($rows->isNotEmpty())
<div class="table-responsive mt-3" role="region" aria-label="{{ $caption }}" tabindex="0">
    <table class="table align-middle mb-0">
        <caption class="caption-top fw-semibold">{{ $caption }}</caption>
        <thead>
            <tr>
                <th scope="col">{{ __('ciqual.nutrient') }}</th>
                <th scope="col">{{ __($calculated ? 'ciqual.subtotal' : 'ciqual.value') }}</th>
                <th scope="col">{{ __('ciqual.unit') }}</th>
                <th scope="col">{{ __('ciqual.status') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $value)
                @php($name = preg_replace('/\s*\([^()]+\)\s*$/u', '', $catalog->label($value)))
                <tr>
                    <th scope="row">{{ $name }}</th>
                    @if ($calculated)
                        <td>{{ $value->known_total === null ? '—' : str_replace('.', app()->getLocale() === 'fr' ? ',' : '.', $value->known_total) }}</td>
                        <td>{{ $value->unit }}</td>
                        <td>
                            {{ __('ciqual.'.$value->completeness) }}
                            <span class="d-block small text-secondary">{{ __('ciqual.coverage', ['known' => $value->quantified_count, 'total' => $value->ingredient_count]) }}</span>
                        </td>
                    @else
                        <td>{{ in_array($value->status, ['quantified', 'less_than'], true) ? $value->raw_value : '—' }}</td>
                        <td>{{ $value->unit }}</td>
                        <td>{{ __('ciqual.'.($value->status ?? 'missing')) }}</td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
