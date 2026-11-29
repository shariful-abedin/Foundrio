@props([
    'eyebrow',
    'title',
    'description' => null,
])

<div {{ $attributes->class('flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between') }}>
    <div class="min-w-0">
        <p class="eyebrow text-brass">{{ $eyebrow }}</p>
        <h1 class="mt-5 font-display text-[clamp(2rem,4vw,3rem)] leading-[1.05] font-medium tracking-[-0.03em] break-words admin:mt-3 admin:text-[clamp(1.6rem,2.4vw,2rem)] admin:leading-tight admin:font-semibold admin:tracking-[-0.02em]">{{ $title }}</h1>
        @if ($description)
            <p class="mt-3 max-w-3xl text-paper/60 admin:mt-1.5">{{ $description }}</p>
        @endif
        @isset($meta)
            {{ $meta }}
        @endisset
    </div>

    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-3">{{ $actions }}</div>
    @endisset
</div>
