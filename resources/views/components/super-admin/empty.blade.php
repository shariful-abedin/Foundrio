@props([
    'title',
    'icon' => 'sparkle',
])

<div {{ $attributes->class(['flex flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-line-strong bg-white/35 px-6 py-10 text-center']) }}>
    <span class="flex size-11 items-center justify-center rounded-2xl bg-white/90 text-ink-3 shadow-sm ring-1 ring-white" aria-hidden="true">
        <x-super-admin.icon :name="$icon" class="size-5" />
    </span>
    <p class="font-display text-sm font-semibold text-ink">{{ $title }}</p>
    @if (trim($slot) !== '')
        <div class="max-w-md text-sm leading-relaxed text-ink-3">{{ $slot }}</div>
    @endif
</div>
