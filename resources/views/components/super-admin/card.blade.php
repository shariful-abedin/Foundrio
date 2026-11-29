@props([
    'title' => null,
    'description' => null,
    'icon' => null,
    // false for content that runs to the edges, e.g. a table.
    'padded' => true,
    'id' => null,
])

<section
    @if ($id) id="{{ $id }}" @endif
    @if ($title) aria-labelledby="{{ $id ?? \Illuminate\Support\Str::slug($title) }}-title" @endif
    {{ $attributes->class(['glass min-w-0 rounded-2xl']) }}
>
    @if ($title || isset($actions))
        <header @class(['flex flex-wrap items-start justify-between gap-x-4 gap-y-3', 'px-4 pt-3.5 sm:px-5', 'pb-3 border-b border-line' => ! $padded])>
            <div class="flex min-w-0 items-center gap-2.5">
                @if ($icon)
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-white/80 text-accent shadow-sm ring-1 ring-white" aria-hidden="true">
                        <x-super-admin.icon :name="$icon" class="size-4.5" />
                    </span>
                @endif
                <div class="min-w-0">
                    @if ($title)
                        <h2 id="{{ $id ?? \Illuminate\Support\Str::slug($title) }}-title" class="font-display text-base font-semibold tracking-tight text-ink">{{ $title }}</h2>
                    @endif
                    @if ($description)
                        <p class="mt-0.5 text-sm leading-relaxed text-ink-3">{{ $description }}</p>
                    @endif
                </div>
            </div>
            @isset($actions)
                <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    <div @class(['p-4 sm:px-5' => $padded, 'pt-3' => $padded && ($title || isset($actions))])>
        {{ $slot }}
    </div>
</section>
