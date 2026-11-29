@props([
    'label',
    'value',
    'hint' => null,
    'icon' => null,
    // neutral | accent | success | warning | danger | info
    'tone' => 'neutral',
    'href' => null,
])

@php
    $iconTone = match ($tone) {
        'accent' => 'bg-accent-soft text-accent-strong',
        'success' => 'bg-success-soft text-success',
        'warning' => 'bg-warning-soft text-warning',
        'danger' => 'bg-danger-soft text-danger',
        'info' => 'bg-info-soft text-info',
        default => 'bg-white/90 text-ink-2',
    };
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class([
    'glass group relative flex min-w-0 animate-rise flex-col justify-between gap-2 overflow-hidden rounded-2xl px-4 py-3.5',
    'transition duration-300 hover:-translate-y-0.5 hover:shadow-[var(--shadow-float)]' => $href,
]) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-ink-3">{{ $label }}</p>
        @if ($icon)
            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg ring-1 ring-white/80 {{ $iconTone }}" aria-hidden="true">
                <x-super-admin.icon :name="$icon" class="size-4.5" />
            </span>
        @endif
    </div>
    <div>
        <p class="font-display text-[1.5rem] leading-none font-semibold tracking-tight text-ink tabular-nums">{{ $value }}</p>
        @if ($hint || isset($footer))
            <p class="mt-1.5 text-xs leading-relaxed text-ink-3">{{ $hint }}{{ $footer ?? '' }}</p>
        @endif
    </div>
    @if ($href)
        <x-icon name="arrow-up-right" class="absolute right-4 bottom-4 size-4 text-ink-3 opacity-0 transition group-hover:opacity-100" />
    @endif
</{{ $tag }}>
