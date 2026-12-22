@props(['name' => 'leaf'])
@php
    $paths = [
        'arrow' => '<path d="M5 12h14m-5-5 5 5-5 5"/>',
        'users' => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2m1-15a3 3 0 0 1 0 6m3 9v-2a6 6 0 0 0-2-4"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 11h18m-13 5h2m4 0h2"/>',
        'notes' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 3h6v3H9zm0 8h6m-6 4h6"/>',
        'leaf' => '<path d="M12 21V11m0 6C5 17 3 12 3 5c6 0 9 4 9 12Zm0-4C12 6 16 3 22 3c0 7-4 11-10 11"/>',
        'mic' => '<rect x="9" y="3" width="6" height="12" rx="3"/><path d="M5 10v2a7 7 0 0 0 14 0v-2m-7 9v3m-4 0h8"/>',
        'wave' => '<path d="M3 10v4m4-8v12m5-16v20m5-16v12m4-8v4"/>',
        'spark' => '<path d="m12 3 2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5L12 3Z"/>',
        'file' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9l-6-6Zm0 0v6h6M8 14h8m-8 4h5"/>',
        'check' => '<rect x="3" y="3" width="18" height="18" rx="5"/><path d="m7 12 3 3 7-7"/>',
        'chart' => '<path d="M4 3v17h17M7 15l4-5 4 2 5-7"/>',
    ];
@endphp
<svg {{ $attributes->class(['marketing-icon']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $paths[$name] ?? $paths['leaf'] !!}</svg>

