@props([
    // Label shown while the request is in flight (see resources/js/portal/submit-state.js).
    'busyLabel' => null,
    // Matches the x-button variants: "dark" on paper surfaces, "primary" (brass) on ink surfaces;
    // "danger" is for destructive actions.
    'variant' => 'dark',
])

@php
    $variants = [
        'dark' => 'bg-ink text-paper hover:bg-graphite disabled:bg-graphite',
        'primary' => 'bg-brass text-ink hover:bg-paper disabled:bg-brass/70 admin:hover:bg-brass-deep',
        'danger' => 'bg-red-700 text-paper hover:bg-red-600 disabled:bg-red-700/70 admin:text-white',
    ];
@endphp

<button
    type="submit"
    data-submit-button
    @if ($busyLabel) data-busy-label="{{ $busyLabel }}" @endif
    {{ $attributes->class([
        'group inline-flex min-h-13 w-full items-center justify-center gap-4 px-7 text-[0.78rem] font-medium tracking-[0.16em] uppercase transition-colors duration-300 disabled:cursor-wait admin:min-h-11 admin:gap-3 admin:rounded-lg admin:px-5 admin:text-sm admin:font-semibold admin:tracking-normal admin:normal-case',
        $variants[$variant] ?? $variants['dark'],
    ]) }}
>
    <span data-submit-label>{{ $slot }}</span>
    <x-icon name="arrow-right" class="size-4 shrink-0 transition-transform duration-500 ease-architect group-hover:translate-x-1 group-aria-busy:hidden" />
    <svg class="hidden size-4 shrink-0 animate-spin group-aria-busy:block" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.25" stroke-width="2" />
        <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
    </svg>
</button>
