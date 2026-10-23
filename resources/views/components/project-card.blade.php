@props([
    'project',
    'aspect' => 'aspect-[4/3]',
    'sizes' => '100vw',
    'headingLevel' => 'h3',
])

@php($categories = collect($project['categories'])->pluck('label')->implode(' / '))

<article {{ $attributes->class('group relative') }}>
    <a href="{{ route('projects.show', $project['slug']) }}" class="relative block overflow-hidden bg-graphite {{ $aspect }}">
        @if ($project['image'])
            <div class="absolute inset-0" data-reveal="clip">
                {{-- Decorative: the heading below already names the link. --}}
                <x-photo
                    :image="$project['image']"
                    :sizes="$sizes"
                    class="h-full w-full"
                    img-class="h-full w-full object-cover transition-[scale] duration-[1400ms] ease-architect group-hover:scale-106"
                />
            </div>
        @endif

        <div class="absolute inset-0 bg-linear-to-t from-ink/90 via-ink/25 to-transparent transition-opacity duration-700 group-hover:opacity-100 sm:opacity-85" aria-hidden="true"></div>
        <div class="absolute inset-0 bg-ink/0 transition-colors duration-700 group-hover:bg-ink/20" aria-hidden="true"></div>

        <span class="absolute top-5 right-5 grid size-12 place-items-center rounded-full border border-paper/40 text-paper opacity-0 transition-[opacity,translate] duration-500 ease-architect group-hover:translate-y-0 group-hover:opacity-100 sm:-translate-y-2 lg:top-7 lg:right-7" aria-hidden="true">
            <x-icon name="arrow-up-right" class="size-5" />
        </span>

        <div class="absolute inset-x-0 bottom-0 p-6 text-paper transition-transform duration-700 ease-architect group-hover:-translate-y-2 sm:p-7 lg:p-9">
            @if ($categories !== '' || $project['year'])
                <p class="flex flex-wrap items-center gap-x-3 text-[0.68rem] font-medium tracking-[0.22em] text-paper/75 uppercase">
                    @if ($categories !== '')
                        <span>{{ $categories }}</span>
                    @endif
                    @if ($categories !== '' && $project['year'])
                        <span class="h-px w-5 bg-brass" aria-hidden="true"></span>
                    @endif
                    @if ($project['year'])
                        <span>{{ $project['year'] }}</span>
                    @endif
                </p>
            @endif
            <{{ $headingLevel }} class="mt-3 font-display text-[1.5rem] leading-tight font-medium tracking-tight sm:text-[1.75rem] lg:text-[2rem]">{{ $project['title'] }}</{{ $headingLevel }}>
            @if ($project['location'])
                <p class="mt-2 flex items-center gap-2 text-sm text-paper/75">
                    <x-icon name="pin" class="size-4 shrink-0 text-brass" />
                    <span>{{ $project['location'] }}</span>
                </p>
            @endif
            <span class="mt-5 block h-px w-12 origin-left bg-brass transition-transform duration-700 ease-architect group-hover:scale-x-[2.5]" aria-hidden="true"></span>
        </div>
    </a>
</article>
