@props([
    'href',
    'variant' => 'light',
    'icon' => 'arrow-right',
])

@php
    $variants = [
        'light' => 'bg-paper text-ink hover:bg-brass',
        'primary' => 'bg-brass text-ink hover:bg-paper',
        'dark' => 'bg-ink text-paper hover:bg-graphite',
        'outline-light' => 'border border-paper/40 text-paper hover:border-paper hover:bg-paper/10',
        'outline-dark' => 'border border-ink/25 text-ink hover:border-ink hover:bg-ink/5',
    ];
@endphp

<a href="{{ $href }}" {{ $attributes->class([
    'group/button inline-flex min-h-13 items-center justify-center gap-4 px-7 text-[0.78rem] font-medium uppercase tracking-[0.16em] whitespace-nowrap transition-colors duration-300',
    $variants[$variant] ?? $variants['light'],
]) }}>
    <span>{{ $slot }}</span>
    @if ($icon)
        <x-icon :name="$icon" class="size-4 shrink-0 transition-transform duration-500 ease-architect group-hover/button:translate-x-1" />
    @endif
</a>
