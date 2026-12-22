@props(['kicker' => null, 'title', 'description' => null, 'id' => null])
<div {{ $attributes->class(['marketing-section-heading']) }}><div>@if($kicker)<p class="marketing-eyebrow">{{ $kicker }}</p>@endif<h2 @if($id) id="{{ $id }}" @endif>{{ $title }}</h2></div>@if($description)<p>{{ $description }}</p>@endif</div>

