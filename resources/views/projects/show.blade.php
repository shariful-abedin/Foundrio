@php
    $categories = collect($project['categories'])->pluck('label')->implode(' / ');
    $summary = collect([$project['projectType'], $project['location'], $project['year']])->filter()->implode(' · ');
    $metaDescription = $project['title'].' — '.($categories !== '' ? $categories.' project' : 'Project')
        .($project['location'] ? ' in '.rtrim($project['location'], '.') : '')
        .' by Foundrio Design & Consultant.';
@endphp

@extends('layouts.site', [
    'title' => $project['title'].' — '.config('pages.projects.meta.title'),
    'description' => $metaDescription,
])

@section('content')
    <x-page-header :eyebrow="$categories !== '' ? $categories : 'Project'" :title="[$project['title']]" :intro="$summary !== '' ? $summary : null">
        <a href="{{ route('projects.index') }}" @class(['link-arrow text-paper/80 hover:text-paper', 'mt-6' => $summary !== ''])>
            <span>All projects</span>
            <x-icon name="arrow-right" class="size-4 text-brass" />
        </a>
    </x-page-header>

    <section class="bg-paper py-16 sm:py-20 lg:py-28" aria-labelledby="details-title">
        <div class="container-site grid gap-12 lg:grid-cols-12 lg:gap-8">
            <div class="lg:col-span-8">
                @if ($project['image'])
                    <div class="overflow-hidden bg-bone">
                        <div data-reveal="clip">
                            <x-photo
                                :image="$project['image']"
                                :alt="$project['title']"
                                sizes="(min-width: 1024px) 64vw, 100vw"
                                loading="eager"
                                img-class="h-auto w-full"
                            />
                        </div>
                    </div>
                @endif

                @if ($project['description'])
                    <div class="mt-10 max-w-2xl space-y-5 text-base leading-relaxed text-slate sm:text-[1.0625rem]">
                        @foreach (preg_split('/\n{2,}/', $project['description']) as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                    </div>
                @endif
            </div>

            <aside class="lg:col-span-4 lg:pl-6" data-reveal data-reveal-delay="1">
                <h2 id="details-title" class="eyebrow text-brass-deep">Project details</h2>

                @if ($project['facts'] !== [])
                    <dl class="mt-6 divide-y divide-ink/12 border-y border-ink/12">
                        @foreach ($project['facts'] as $fact)
                            <div class="grid grid-cols-[minmax(0,8.5rem)_1fr] gap-4 py-4 text-sm">
                                <dt class="text-slate">{{ $fact['label'] }}</dt>
                                <dd class="font-medium text-ink">{{ $fact['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @else
                    <p class="mt-6 text-sm leading-relaxed text-slate">Details for this project have not been published yet.</p>
                @endif

                <x-button :href="route('contact')" variant="dark" class="mt-10 w-full">Discuss a similar project</x-button>
            </aside>
        </div>
    </section>

    @if ($project['gallery'] !== [])
        <section class="bg-bone py-16 sm:py-20 lg:py-28" aria-labelledby="gallery-title">
            <div class="container-site">
                <h2 id="gallery-title" class="eyebrow text-brass-deep">Gallery</h2>

                <ul class="mt-10 grid gap-4 sm:grid-cols-2 sm:gap-6 lg:gap-8">
                    @foreach ($project['gallery'] as $image)
                        <li class="overflow-hidden bg-graphite">
                            <div data-reveal="clip">
                                <x-photo
                                    :image="$image"
                                    :alt="$project['title'].' — image '.$loop->iteration.' of '.$loop->count"
                                    sizes="(min-width: 640px) 50vw, 100vw"
                                    class="aspect-video"
                                    img-class="h-full w-full object-cover"
                                />
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($previous || $next)
        <nav class="border-t border-ink/12 bg-paper" aria-label="More projects">
            <div class="container-site grid sm:grid-cols-2">
                @if ($previous)
                    <a href="{{ route('projects.show', $previous['slug']) }}" class="group flex flex-col gap-3 py-10 sm:pr-8 lg:py-14">
                        <span class="eyebrow text-brass-deep">Previous project</span>
                        <span class="font-display text-[1.5rem] leading-tight font-medium tracking-tight transition-colors group-hover:text-brass-deep">{{ $previous['title'] }}</span>
                    </a>
                @else
                    <span aria-hidden="true"></span>
                @endif

                @if ($next)
                    <a href="{{ route('projects.show', $next['slug']) }}" class="group flex flex-col gap-3 border-t border-ink/12 py-10 sm:items-end sm:border-t-0 sm:border-l sm:pl-8 sm:text-right lg:py-14">
                        <span class="eyebrow text-brass-deep">Next project</span>
                        <span class="font-display text-[1.5rem] leading-tight font-medium tracking-tight transition-colors group-hover:text-brass-deep">{{ $next['title'] }}</span>
                    </a>
                @endif
            </div>
        </nav>
    @endif
@endsection
