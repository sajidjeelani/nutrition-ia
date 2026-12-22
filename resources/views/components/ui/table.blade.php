@props(['caption', 'headers' => [], 'rows' => []])
<div {{ $attributes->class(['table-responsive', 'ui-table-wrap']) }}><table class="table ui-table"><caption class="visually-hidden">{{ $caption }}</caption><thead><tr>@foreach($headers as $header)<th scope="col">{{ $header }}</th>@endforeach</tr></thead><tbody>{{ $slot }}</tbody></table></div>
