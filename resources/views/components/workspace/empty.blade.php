@props([
    'title',
    // Optional icon name shown above the title, e.g. "folder".
    'icon' => null,
])

<div {{ $attributes->class('border border-dashed border-paper/15 px-6 py-12 text-center admin:rounded-xl admin:border-paper/20 admin:bg-charcoal') }}>
    @if ($icon)
        <span class="mx-auto mb-5 flex size-12 items-center justify-center rounded-full border border-brass/30 bg-brass/10 text-brass">
            <x-icon :name="$icon" class="size-5" />
        </span>
    @endif
    <p class="font-display text-lg font-medium admin:font-semibold">{{ $title }}</p>
    @if ($slot->isNotEmpty())
        <div class="mx-auto mt-2 max-w-md text-sm text-paper/60">{{ $slot }}</div>
    @endif
</div>
