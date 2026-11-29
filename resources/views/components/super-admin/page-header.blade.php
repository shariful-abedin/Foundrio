@props([
    'title',
    'eyebrow' => null,
    'description' => null,
])

<div {{ $attributes->class(['flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between']) }}>
    <div class="min-w-0">
        @if ($eyebrow)
            <p class="inline-flex items-center gap-2 text-xs font-semibold tracking-[0.12em] text-accent uppercase">
                <span class="size-1.5 rounded-full bg-accent" aria-hidden="true"></span>{{ $eyebrow }}
            </p>
        @endif
        <h1 @class(['font-display text-[1.35rem] leading-tight font-semibold tracking-tight text-ink sm:text-[1.5rem]', 'mt-1' => $eyebrow])>{{ $title }}</h1>
        @if ($description)
            <p class="mt-1 max-w-3xl text-sm leading-relaxed text-ink-2">{{ $description }}</p>
        @endif
        {{ $meta ?? '' }}
    </div>

    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
