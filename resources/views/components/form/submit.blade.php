@props([
    // Label shown while the request is in flight (see resources/js/portal/submit-state.js).
    'busyLabel' => null,
])

<button
    type="submit"
    data-submit-button
    @if ($busyLabel) data-busy-label="{{ $busyLabel }}" @endif
    {{ $attributes->class('group inline-flex min-h-13 w-full items-center justify-center gap-4 bg-ink px-7 text-[0.78rem] font-medium tracking-[0.16em] text-paper uppercase transition-colors duration-300 hover:bg-graphite disabled:cursor-wait disabled:bg-graphite') }}
>
    <span data-submit-label>{{ $slot }}</span>
    <x-icon name="arrow-right" class="size-4 shrink-0 transition-transform duration-500 ease-architect group-hover:translate-x-1 group-aria-busy:hidden" />
    <svg class="hidden size-4 shrink-0 animate-spin group-aria-busy:block" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.25" stroke-width="2" />
        <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
    </svg>
</button>
