@php
    $slides = $hero['slides'];
    $slideCount = str_pad((string) count($slides), 2, '0', STR_PAD_LEFT);
    $feature = $hero['feature'];
@endphp

@push('preloads')
    {{-- Let the browser start fetching the first hero image before CSS/JS. --}}
    @if ($firstSlideSrcset = app(\App\Support\ImageManifest::class)->srcset($slides[0]['image']))
        <link rel="preload" as="image" type="image/webp" fetchpriority="high" imagesrcset="{{ $firstSlideSrcset }}" imagesizes="100vw">
    @endif
@endpush

<section
    id="top"
    class="relative z-10 flex min-h-svh flex-col bg-ink text-paper"
    aria-roledescription="carousel"
    aria-label="Introduction"
    data-hero-slider
    data-interval="{{ $hero['slide_interval'] }}"
>
    {{-- Background slides --}}
    <div class="absolute inset-0 overflow-hidden">
        <div class="absolute inset-x-0 -top-[12%] h-[124%]" data-parallax="0.16">
            @foreach ($slides as $slide)
                <div
                    @class(['hero-slide absolute inset-0', 'is-active' => $loop->first])
                    role="group"
                    aria-roledescription="slide"
                    aria-label="{{ $loop->iteration }} of {{ count($slides) }}: {{ $slide['label'] }}"
                    @unless ($loop->first) aria-hidden="true" @endunless
                    data-hero-slide
                    data-label="{{ $slide['label'] }}"
                    data-caption="{{ $slide['caption'] }}"
                >
                    <x-picture
                        :name="$slide['image']"
                        :alt="$slide['alt']"
                        sizes="100vw"
                        :loading="$loop->first ? 'eager' : 'lazy'"
                        :fetchpriority="$loop->first ? 'high' : null"
                        :deferred="! $loop->first"
                        class="h-full w-full"
                        img-class="h-full w-full object-cover"
                    />
                </div>
            @endforeach
        </div>

        <div class="absolute inset-0 bg-linear-to-r from-ink/90 via-ink/55 to-ink/15" aria-hidden="true"></div>
        <div class="absolute inset-x-0 bottom-0 h-2/3 bg-linear-to-t from-ink via-ink/50 to-transparent" aria-hidden="true"></div>
        <div class="absolute inset-x-0 top-0 h-40 bg-linear-to-b from-ink/70 to-transparent" aria-hidden="true"></div>
        <div class="container-site pointer-events-none absolute inset-0 hidden md:block" aria-hidden="true">
            <div class="grid-lines h-full w-full"></div>
        </div>
    </div>

    {{-- Headline --}}
    <div class="container-site relative flex flex-1 flex-col justify-end pt-32 pb-36 sm:pb-40 lg:pb-44">
        <div class="max-w-[60rem]">
            <p class="eyebrow text-brass" data-hero-animate>{{ $hero['eyebrow'] }}</p>

            <h1 class="heading-hero mt-7 uppercase">
                <span class="block overflow-hidden pb-[0.06em]">
                    <span class="block" data-hero-animate="rise" data-reveal-delay="1">{{ $hero['title'][0] }}</span>
                </span>
                <span class="block overflow-hidden pb-[0.08em]">
                    <span class="heading-accent text-stone" data-hero-animate="rise" data-reveal-delay="2">{{ $hero['title'][1] }}</span>
                </span>
            </h1>

            <p class="mt-7 flex flex-wrap items-center gap-x-3 gap-y-2 text-xs font-medium tracking-[0.2em] sm:gap-x-4 sm:tracking-[0.24em] text-paper/80 uppercase sm:text-[0.8rem]" data-hero-animate data-reveal-delay="3">
                @foreach ($hero['disciplines'] as $discipline)
                    <span>{{ $discipline }}.</span>
                    @unless ($loop->last)
                        <span class="h-px w-6 bg-brass max-sm:hidden" aria-hidden="true"></span>
                    @endunless
                @endforeach
            </p>

            <p class="mt-6 max-w-xl text-base leading-relaxed text-paper/75 sm:text-lg" data-hero-animate data-reveal-delay="3">{{ $hero['lead'] }}</p>

            <div class="mt-10 flex flex-col gap-3 sm:flex-row" data-hero-animate data-reveal-delay="4">
                <x-button :href="'#'.$hero['primary_cta']['anchor']" variant="light">{{ $hero['primary_cta']['label'] }}</x-button>
                <x-button :href="isset($hero['secondary_cta']['route']) ? route($hero['secondary_cta']['route']) : '#'.$hero['secondary_cta']['anchor']" variant="outline-light">{{ $hero['secondary_cta']['label'] }}</x-button>
            </div>
        </div>
    </div>

    {{-- Bottom bar: scroll indicator and slide controls --}}
    <div class="container-site absolute inset-x-0 bottom-0 pb-6 sm:pb-8">
        <div class="flex items-end justify-between gap-6 border-t border-paper/15 pt-5">
            <a href="#about" class="group hidden items-center gap-4 text-[0.7rem] font-medium tracking-[0.28em] whitespace-nowrap text-paper/70 uppercase transition-colors hover:text-paper md:flex">
                <span class="scroll-indicator-line" aria-hidden="true"></span>
                <span>Scroll to explore</span>
            </a>

            <div class="flex w-full items-center justify-between gap-4 md:w-auto md:justify-start xl:mr-[22rem]" data-hero-controls>
                <p class="font-display text-sm whitespace-nowrap tabular-nums text-paper/80" aria-hidden="true">
                    <span class="text-paper" data-hero-current>01</span>
                    <span class="mx-1 text-paper/40">/</span>
                    <span>{{ $slideCount }}</span>
                </p>

                <span class="relative hidden h-px w-20 overflow-hidden bg-paper/25 sm:block" aria-hidden="true">
                    <span class="hero-progress-bar absolute inset-0 bg-brass" data-hero-progress></span>
                </span>

                <p class="min-w-0 flex-1 truncate text-[0.7rem] font-medium tracking-[0.2em] text-paper/75 uppercase sm:tracking-[0.24em] md:w-44 md:flex-none" data-hero-caption aria-live="off">
                    {{ $slides[0]['label'] }}
                </p>

                <div class="flex items-center">
                    <button type="button" class="grid size-10 place-items-center text-paper/75 transition-colors hover:text-paper" aria-label="Pause slideshow" data-hero-toggle>
                        <x-icon name="pause" class="size-4" data-icon-pause />
                        <x-icon name="play" class="hidden size-4" data-icon-play />
                    </button>
                    <button type="button" class="grid size-10 place-items-center text-paper/75 transition-colors hover:text-paper" aria-label="Next slide" data-hero-next>
                        <x-icon name="arrow-right" class="size-4" />
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Floating project card overlapping the next section --}}
    <div class="container-site pointer-events-none absolute inset-x-0 bottom-0 hidden xl:block">
        {{-- Parallax, reveal and float each animate `transform`, so each gets its own layer. --}}
        <div class="pointer-events-auto relative ml-auto w-[18.5rem] translate-y-[32%]" data-parallax="-0.06">
            <div data-hero-animate data-reveal-delay="5">
                <figure class="group animate-float-slow">
                    <div class="overflow-hidden shadow-[0_40px_80px_-30px_rgb(0_0_0/0.75)] ring-1 ring-paper/10">
                        <x-picture
                            :name="$feature['image']"
                            :alt="$feature['alt']"
                            sizes="296px"
                            class="aspect-[4/5]"
                            img-class="h-full w-full object-cover transition-[scale] duration-1000 ease-architect group-hover:scale-105"
                        />
                    </div>
                    <figcaption class="absolute -bottom-6 -left-20 w-60 bg-paper p-5 text-ink shadow-[0_30px_60px_-25px_rgb(0_0_0/0.6)]">
                        <span class="eyebrow text-[0.65rem] text-brass-deep">{{ $feature['label'] }}</span>
                        <span class="mt-3 block font-display text-lg leading-tight font-medium">{{ $feature['title'] }}</span>
                        <span class="mt-2 block text-xs tracking-wide text-slate">{{ $feature['meta'] }}</span>
                    </figcaption>
                </figure>
            </div>
        </div>
    </div>
</section>
