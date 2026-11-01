@props([
    'eyebrow',
    'title',
    'description' => null,
])

<div {{ $attributes->class('flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between') }}>
    <div class="min-w-0">
        <p class="eyebrow text-brass">{{ $eyebrow }}</p>
        <h1 class="mt-5 font-display text-[clamp(2rem,4vw,3rem)] leading-[1.05] font-medium tracking-[-0.03em] break-words">{{ $title }}</h1>
        @if ($description)
            <p class="mt-3 max-w-3xl text-paper/60">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-3">{{ $actions }}</div>
    @endisset
</div>
