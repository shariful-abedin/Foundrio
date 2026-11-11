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
        'group flex h-full flex-col border bg-charcoal p-6 transition-colors admin:rounded-xl admin:p-5 admin:shadow-card',
        'border-paper/10' => ! $alert,
        'border-red-400/40' => $alert,
        'hover:border-brass/60 admin:transition admin:duration-300 admin:ease-architect admin:hover:-translate-y-0.5 admin:hover:shadow-card-raised' => $href,
    ]) }}
>
    <span class="flex items-center justify-between gap-4">
        <span class="text-[0.7rem] font-medium tracking-[0.22em] text-paper/60 uppercase admin:text-sm admin:tracking-normal admin:text-paper/70 admin:normal-case">{{ $label }}</span>
        @if ($icon)
            {{-- In the admin panel the icon sits on a small tinted tile. --}}
            <x-icon :name="$icon" @class(['size-5 shrink-0 admin:size-9 admin:rounded-lg admin:p-2', 'text-brass admin:bg-brass/10' => ! $alert, 'text-red-300 admin:bg-red-400/10' => $alert]) />
        @endif
    </span>
    <span @class([
        'mt-6 font-display leading-none font-medium tabular-nums break-words admin:mt-4 admin:font-semibold admin:tracking-tight',
        'text-[clamp(1.75rem,3vw,2.75rem)]' => ! $isLongValue,
        'text-[clamp(1.25rem,1.7vw,1.75rem)] leading-tight' => $isLongValue,
    ])>{{ $value }}</span>
    @if ($note)
        <span class="mt-3 text-sm text-paper/55">{{ $note }}</span>
    @endif
</{{ $tag }}>
