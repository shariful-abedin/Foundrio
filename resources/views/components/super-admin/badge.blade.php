@props([
    // neutral | accent | success | warning | danger | info | progress
    'tone' => 'neutral',
    'dot' => true,
])

@php
    $classes = match ($tone) {
        'accent' => 'bg-accent-soft text-accent-strong ring-accent/15',
        'success' => 'bg-success-soft text-[#0b5c3b] ring-success/15',
        'warning' => 'bg-warning-soft text-[#7a4600] ring-warning/20',
        'danger' => 'bg-danger-soft text-[#8a1a12] ring-danger/15',
        'info', 'progress' => 'bg-info-soft text-[#174a96] ring-info/15',
        default => 'bg-white/80 text-ink-2 ring-line-strong',
    };
    $dotClass = match ($tone) {
        'accent' => 'bg-accent',
        'success' => 'bg-success',
        'warning' => 'bg-warning',
        'danger' => 'bg-danger',
        'info', 'progress' => 'bg-info',
        default => 'bg-ink-3',
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap ring-1 ring-inset', $classes]) }}>
    @if ($dot)
        <span class="size-1.5 rounded-full {{ $dotClass }}" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
