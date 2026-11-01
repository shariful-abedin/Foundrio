@props([
    'label',
    'value',
    'note' => null,
    'icon' => null,
    // When given, the whole card links there.
    'href' => null,
    // Highlights a figure that needs attention, e.g. overdue tasks.
    'alert' => false,
])

@php
    $tag = $href ? 'a' : 'div';
    // Long figures such as "BDT 25,690,000.00" get a smaller size so they stay on one line.
    $isLongValue = mb_strlen((string) $value) > 9;
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->class([
        'group flex h-full flex-col border bg-charcoal p-6 transition-colors',
        'border-paper/10' => ! $alert,
        'border-red-400/40' => $alert,
        'hover:border-brass/60' => $href,
    ]) }}
>
    <span class="flex items-center justify-between gap-4">
        <span class="text-[0.7rem] font-medium tracking-[0.22em] text-paper/60 uppercase">{{ $label }}</span>
        @if ($icon)
            <x-icon :name="$icon" @class(['size-5 shrink-0', 'text-brass' => ! $alert, 'text-red-300' => $alert]) />
        @endif
    </span>
    <span @class([
        'mt-6 font-display leading-none font-medium tabular-nums break-words',
        'text-[clamp(1.75rem,3vw,2.75rem)]' => ! $isLongValue,
        'text-[clamp(1.25rem,1.7vw,1.75rem)] leading-tight' => $isLongValue,
    ])>{{ $value }}</span>
    @if ($note)
        <span class="mt-3 text-sm text-paper/55">{{ $note }}</span>
    @endif
</{{ $tag }}>
