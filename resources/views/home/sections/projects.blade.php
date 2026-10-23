@php
    [$featured, $tall, $secondary, $closing] = array_pad($projects['items'], 4, null);
@endphp

<section id="projects" class="relative bg-paper py-24 sm:py-28 lg:py-36" aria-labelledby="projects-title">
    <div class="container-site">
        <div class="grid gap-8 lg:grid-cols-12 lg:items-end">
            <x-section-heading
                class="lg:col-span-7"
                heading-id="projects-title"
                :eyebrow="$projects['eyebrow']"
                :title="$projects['title']"
            />
            <div class="lg:col-span-4 lg:col-start-9" data-reveal data-reveal-delay="2">
                <p class="max-w-md text-base leading-relaxed text-slate">{{ $projects['intro'] }}</p>
                @if ($projects['placeholder'])
                    <x-placeholder-note class="mt-5">{{ $projects['note'] }}</x-placeholder-note>
                @endif
                <a href="{{ route('projects.index') }}" class="link-arrow mt-8 text-ink">
                    <span>{{ $projects['cta_label'] }}</span>
                    <x-icon name="arrow-right" class="size-4 text-brass-deep" />
                </a>
            </div>
        </div>

        {{-- Editorial layout: two offset columns, the right one overlapping the left on large screens. --}}
        <div class="mt-16 grid gap-6 sm:gap-8 md:grid-cols-12 lg:mt-24">
            <div class="grid content-start gap-6 sm:gap-8 md:col-span-7 lg:gap-12">
                @if ($featured)
                    <x-project-card :project="$featured" aspect="aspect-[4/3] sm:aspect-[16/11]" sizes="(min-width: 768px) 58vw, 100vw" data-reveal />
                @endif
                @if ($secondary)
                    <x-project-card :project="$secondary" aspect="aspect-[4/5]" sizes="(min-width: 768px) 46vw, 100vw" class="md:ml-[18%] lg:mr-12" data-reveal />
                @endif
            </div>

            <div class="relative z-10 grid content-start gap-6 sm:gap-8 md:col-span-5 md:pt-24 lg:-ml-16 lg:gap-12 lg:pt-40">
                @if ($tall)
                    <x-project-card :project="$tall" aspect="aspect-[4/5]" sizes="(min-width: 768px) 42vw, 100vw" data-reveal />
                @endif
                @if ($closing)
                    <x-project-card :project="$closing" aspect="aspect-[4/3]" sizes="(min-width: 768px) 42vw, 100vw" data-reveal />
                @endif
            </div>
        </div>
    </div>
</section>
