@props(['title'])

<div {{ $attributes->class('border border-dashed border-paper/15 px-6 py-12 text-center') }}>
    <p class="font-display text-lg font-medium">{{ $title }}</p>
    @if ($slot->isNotEmpty())
        <div class="mx-auto mt-2 max-w-md text-sm text-paper/60">{{ $slot }}</div>
    @endif
</div>
