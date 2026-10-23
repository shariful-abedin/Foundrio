{{-- Rendered from resources/data/future-projects.json (entered by hand; the public website does not publish future work). --}}
<section id="upcoming" class="bg-bone py-20 sm:py-24 lg:py-32" aria-labelledby="upcoming-title">
    <div class="container-site">
        <div class="grid gap-8 lg:grid-cols-12 lg:items-end">
            <x-section-heading
                class="lg:col-span-7"
                heading-id="upcoming-title"
                :eyebrow="$upcoming['eyebrow']"
                :title="$upcoming['title']"
            />
            <p class="max-w-md text-base leading-relaxed text-slate lg:col-span-4 lg:col-start-9" data-reveal data-reveal-delay="2">{{ $upcoming['intro'] }}</p>
        </div>

        @if ($upcomingCount === 0)
            <div class="mt-14 flex flex-col items-start gap-5 border border-ink/12 bg-paper p-8 sm:flex-row sm:items-center sm:p-10 lg:mt-20" data-reveal>
                <x-icon name="pin" :stroke="1.2" class="size-9 shrink-0 text-brass-deep" />
                <p class="font-display text-xl leading-snug font-medium tracking-tight">{{ $upcoming['empty'] }}</p>
            </div>
        @else
            <nav aria-label="Filter upcoming projects by location" class="mt-14 flex flex-wrap gap-2 lg:mt-20">
                <x-filter-link :href="request()->fullUrlWithoutQuery(['location']).'#upcoming'" :active="$activeLocation === null" :count="$upcomingCount">All locations</x-filter-link>
                @foreach ($locations as $location)
                    <x-filter-link
                        :href="request()->fullUrlWithQuery(['location' => $location['slug']]).'#upcoming'"
                        :active="($activeLocation['slug'] ?? null) === $location['slug']"
                        :count="$location['count']"
                    >{{ $location['name'] }}</x-filter-link>
                @endforeach
            </nav>

            <ul class="mt-10 grid gap-px border-y border-ink/12 bg-ink/12 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($upcomingProjects as $project)
                    @php($meta = collect([$project['categoryLabel'], $project['expectedStart'] ? 'Expected start: '.$project['expectedStart'] : null])->filter()->implode(' · '))

                    <li class="flex flex-col bg-bone p-7 sm:p-9" data-reveal data-reveal-delay="{{ $loop->index % 3 }}">
                        <p class="flex items-start gap-3 text-sm text-slate">
                            <x-icon name="pin" class="mt-0.5 size-4 shrink-0 text-brass-deep" />
                            <span>
                                <span class="font-medium text-ink">{{ $project['location']['name'] }}</span>
                                @if ($project['location']['address'])
                                    <span class="mt-1 block">{{ $project['location']['address'] }}</span>
                                @endif
                            </span>
                        </p>

                        <h3 class="mt-8 font-display text-[1.45rem] leading-tight font-medium tracking-tight">{{ $project['title'] }}</h3>

                        @if ($meta !== '')
                            <p class="mt-3 text-[0.68rem] font-medium tracking-[0.22em] text-brass-deep uppercase">{{ $meta }}</p>
                        @endif

                        @if ($project['description'])
                            <p class="mt-4 text-[0.95rem] leading-relaxed text-slate">{{ $project['description'] }}</p>
                        @endif

                        @if ($project['location']['mapUrl'])
                            <a href="{{ $project['location']['mapUrl'] }}" class="link-arrow mt-auto self-start pt-8 text-ink" rel="noopener noreferrer" target="_blank">
                                <span>View on map<span class="sr-only"> — {{ $project['title'] }} (opens in a new tab)</span></span>
                                <x-icon name="arrow-up-right" class="size-4 text-brass-deep" />
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
