@props([
    'href' => null,
    'type' => 'button',
    // primary | secondary | ghost | danger
    'variant' => 'primary',
    'size' => 'md',
    'icon' => null,
    // Label shown while the form submits (forms with data-submit-state).
    'busyLabel' => null,
])

@php
    $classes = [
        'inline-flex items-center justify-center gap-2 rounded-xl font-semibold whitespace-nowrap transition duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-50',
        'h-10 px-4 text-sm' => $size === 'md',
        'h-8 px-3 text-xs' => $size === 'sm',
        'bg-ink text-white shadow-[var(--shadow-button)] hover:bg-[#2c3038] active:translate-y-px' => $variant === 'primary',
        'bg-white/80 text-ink ring-1 ring-line-strong backdrop-blur hover:bg-white hover:ring-ink/20' => $variant === 'secondary',
        'text-ink-2 hover:bg-white/70 hover:text-ink' => $variant === 'ghost',
        'bg-danger text-white shadow-[var(--shadow-button)] hover:bg-[#951c13] active:translate-y-px' => $variant === 'danger',
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)
            <x-super-admin.icon :name="$icon" class="size-4 shrink-0" />
        @endif
        <span class="inline-flex items-center gap-1.5">{{ $slot }}</span>
    </a>
@else
    <button
        type="{{ $type }}"
        @if ($type === 'submit') data-submit-button @if ($busyLabel) data-busy-label="{{ $busyLabel }}" @endif @endif
        {{ $attributes->class($classes) }}
    >
        @if ($icon)
            <x-super-admin.icon :name="$icon" class="size-4 shrink-0" />
        @endif
        <span class="inline-flex items-center gap-1.5" @if ($type === 'submit') data-submit-label @endif>{{ $slot }}</span>
    </button>
@endif
