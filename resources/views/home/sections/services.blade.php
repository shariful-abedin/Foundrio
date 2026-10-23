<section id="services" class="relative bg-ink py-24 text-paper sm:py-28 lg:py-36" aria-labelledby="services-title">
    <div class="container-site">
        <div class="grid gap-8 lg:grid-cols-12 lg:items-end">
            <x-section-heading
                class="lg:col-span-7"
                tone="dark"
                heading-id="services-title"
                :eyebrow="$services['eyebrow']"
                :title="$services['title']"
            />
            <p class="max-w-md text-base leading-relaxed text-paper/70 lg:col-span-4 lg:col-start-9" data-reveal data-reveal-delay="2">{{ $services['intro'] }}</p>
        </div>

        <ul class="mt-16 grid border-t border-l border-paper/10 sm:grid-cols-2 lg:mt-20 lg:grid-cols-3">
            @foreach ($services['items'] as $service)
                <li class="group relative isolate overflow-hidden border-r border-b border-paper/10" data-reveal data-reveal-delay="{{ $loop->index % 3 }}">
                    {{-- Hover imagery --}}
                    <div class="absolute inset-0 -z-10 opacity-0 transition-opacity duration-700 ease-architect group-focus-within:opacity-100 group-hover:opacity-100" aria-hidden="true">
                        <x-picture
                            :name="$service['image']"
                            sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                            class="h-full w-full"
                            img-class="h-full w-full scale-110 object-cover transition-[scale] duration-[1600ms] ease-architect group-hover:scale-100"
                        />
                        <div class="absolute inset-0 bg-linear-to-t from-ink via-ink/80 to-ink/45"></div>
                    </div>
                    <span class="absolute inset-x-0 top-0 h-px origin-left scale-x-0 bg-brass transition-transform duration-700 ease-architect group-focus-within:scale-x-100 group-hover:scale-x-100" aria-hidden="true"></span>

                    <div class="flex min-h-[21rem] flex-col justify-between gap-12 p-7 sm:p-8 lg:min-h-[24rem] lg:p-10">
                        <div class="flex items-start justify-between">
                            <p class="flex items-center gap-3 text-sm">
                                <span class="font-display tracking-wider text-brass">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="text-[0.68rem] font-medium tracking-[0.22em] text-paper/55 uppercase">{{ $service['group'] }}</span>
                            </p>
                            <x-icon :name="$service['icon']" :stroke="1.1" class="size-11 text-paper/60 transition-colors duration-500 group-hover:text-brass" />
                        </div>

                        <div class="transition-transform duration-700 ease-architect group-hover:-translate-y-2">
                            <h3 class="font-display text-[1.65rem] leading-tight font-medium tracking-tight lg:text-[1.85rem]">{{ $service['title'] }}</h3>
                            @if ($service['description'])
                                <p class="mt-4 text-[0.95rem] leading-relaxed text-paper/65 transition-colors duration-500 group-hover:text-paper/85">{{ $service['description'] }}</p>
                            @endif
                            <a href="#contact" class="link-arrow mt-8 text-paper/80 hover:text-paper">
                                <span>{{ $services['cta_label'] }}<span class="sr-only"> — {{ $service['title'] }}</span></span>
                                <x-icon name="arrow-right" class="size-4 text-brass" />
                            </a>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</section>
