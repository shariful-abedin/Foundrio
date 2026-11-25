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
    {{ $attributes->class(['glass min-w-0 rounded-3xl']) }}
>
    @if ($title || isset($actions))
        <header @class(['flex flex-wrap items-start justify-between gap-x-4 gap-y-3', 'px-5 pt-5 sm:px-6 sm:pt-6', 'pb-4 border-b border-line' => ! $padded])>
            <div class="flex min-w-0 items-start gap-3">
                @if ($icon)
                    <span class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-xl bg-white/80 text-accent shadow-sm ring-1 ring-white" aria-hidden="true">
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

    <div @class(['p-5 sm:p-6' => $padded, 'pt-4 sm:pt-5' => $padded && ($title || isset($actions))])>
        {{ $slot }}
    </div>
</section>
