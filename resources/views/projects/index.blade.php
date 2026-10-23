@extends('layouts.site', [
    'title' => $page['meta']['title'],
    'description' => $page['meta']['description'],
])

@section('content')
    <x-page-header :eyebrow="$page['eyebrow']" :title="$page['title']" :intro="$page['intro']" />

    <section id="completed" class="bg-paper py-16 sm:py-20 lg:py-28" aria-labelledby="completed-title">
        <div class="container-site">
            <div class="flex flex-col gap-6 border-b border-ink/12 pb-8 lg:flex-row lg:items-end lg:justify-between">
                <h2 id="completed-title" class="font-display text-[1.75rem] leading-tight font-medium tracking-tight">
                    {{ $activeCategory['label'] ?? 'All' }} projects
                    <span class="text-slate tabular-nums">({{ count($projects) }})</span>
                </h2>

                <nav aria-label="Filter projects by category" class="flex flex-wrap gap-2">
                    <x-filter-link :href="request()->fullUrlWithoutQuery(['category']).'#completed'" :active="$activeCategory === null" :count="$projectCount">All</x-filter-link>
                    @foreach ($categories as $category)
                        <x-filter-link
                            :href="request()->fullUrlWithQuery(['category' => $category['slug']]).'#completed'"
                            :active="($activeCategory['slug'] ?? null) === $category['slug']"
                            :count="$category['count']"
                        >{{ $category['label'] }}</x-filter-link>
                    @endforeach
                </nav>
            </div>

            <ul class="mt-12 grid gap-6 sm:grid-cols-2 sm:gap-8 lg:mt-16 lg:gap-x-10 lg:gap-y-12">
                @foreach ($projects as $project)
                    <li>
                        <x-project-card :project="$project" sizes="(min-width: 640px) 50vw, 100vw" data-reveal />
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    @include('projects.sections.upcoming', ['upcoming' => $page['upcoming']])
@endsection
