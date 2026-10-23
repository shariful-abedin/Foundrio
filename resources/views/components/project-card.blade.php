@props([
    'project',
    'aspect' => 'aspect-[4/3]',
    'sizes' => '100vw',
    'headingLevel' => 'h3',
])

@php($tag = $project['url'] ? 'a' : 'div')

<article {{ $attributes->class('group relative') }}>
    <{{ $tag }} @if ($project['url']) href="{{ $project['url'] }}" @endif class="relative block overflow-hidden bg-graphite {{ $aspect }}">
        <div class="absolute inset-0" data-reveal="clip">
            <x-picture
                :name="$project['image']"
                :alt="$project['alt']"
                :sizes="$sizes"
                class="h-full w-full"
                img-class="h-full w-full object-cover transition-[scale] duration-[1400ms] ease-architect group-hover:scale-106"
            />
        </div>

        <div class="absolute inset-0 bg-linear-to-t from-ink/90 via-ink/25 to-transparent transition-opacity duration-700 group-hover:opacity-100 sm:opacity-85" aria-hidden="true"></div>
        <div class="absolute inset-0 bg-ink/0 transition-colors duration-700 group-hover:bg-ink/20" aria-hidden="true"></div>

        <span class="absolute top-5 right-5 grid size-12 place-items-center rounded-full border border-paper/40 text-paper opacity-0 transition-[opacity,translate] duration-500 ease-architect group-hover:translate-y-0 group-hover:opacity-100 sm:-translate-y-2 lg:top-7 lg:right-7" aria-hidden="true">
            <x-icon name="arrow-up-right" class="size-5" />
        </span>

        <div class="absolute inset-x-0 bottom-0 p-6 text-paper transition-transform duration-700 ease-architect group-hover:-translate-y-2 sm:p-7 lg:p-9">
            <p class="flex flex-wrap items-center gap-x-3 text-[0.68rem] font-medium tracking-[0.22em] text-paper/75 uppercase">
                <span>{{ $project['category'] }}</span>
                <span class="h-px w-5 bg-brass" aria-hidden="true"></span>
                <span>{{ $project['year'] }}</span>
            </p>
            <{{ $headingLevel }} class="mt-3 font-display text-[1.5rem] leading-tight font-medium tracking-tight sm:text-[1.75rem] lg:text-[2rem]">{{ $project['name'] }}</{{ $headingLevel }}>
            <p class="mt-2 flex items-center gap-2 text-sm text-paper/75">
                <x-icon name="pin" class="size-4 shrink-0 text-brass" />
                <span>{{ $project['location'] }}</span>
            </p>
            <span class="mt-5 block h-px w-12 origin-left bg-brass transition-transform duration-700 ease-architect group-hover:scale-x-[2.5]" aria-hidden="true"></span>
        </div>
    </{{ $tag }}>
</article>
