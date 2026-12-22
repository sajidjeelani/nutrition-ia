@props(['name', 'initials' => null, 'tone' => 'teal', 'size' => 'md'])
<span {{ $attributes->class(['ui-avatar', 'ui-avatar--'.$tone, 'ui-avatar--'.$size]) }} role="img" aria-label="{{ __('ui.avatar_of', ['name' => $name]) }}">{{ $initials ?? \Illuminate\Support\Str::of($name)->explode(' ')->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') }}</span>
