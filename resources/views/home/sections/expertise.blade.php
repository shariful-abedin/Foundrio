<section id="expertise" class="bg-bone py-24 sm:py-28 lg:py-36" aria-labelledby="expertise-title" data-expertise>
    <div class="container-site grid gap-14 lg:grid-cols-12 lg:gap-8">
        <div class="lg:col-span-5">
            <div class="lg:sticky lg:top-28">
                <x-section-heading
                    heading-id="expertise-title"
                    :eyebrow="$expertise['eyebrow']"
                    :title="$expertise['title']"
                />
                <p class="mt-8 max-w-md text-base leading-relaxed text-slate" data-reveal data-reveal-delay="2">{{ $expertise['intro'] }}</p>

                {{-- Decorative image that follows the active discipline. --}}
                <div class="relative mt-12 hidden aspect-[4/3] overflow-hidden bg-graphite md:block lg:max-w-[30rem]" aria-hidden="true" data-reveal="clip">
                    @foreach ($expertise['items'] as $item)
                        <div @class(['expertise-image absolute inset-0', 'is-active' => $loop->first]) data-expertise-image>
                            <x-picture
                                :name="$item['image']"
                                sizes="(min-width: 1024px) 30rem, 90vw"
                                class="h-full w-full"
                                img-class="h-full w-full object-cover"
                            />
                        </div>
                    @endforeach
                    <div class="absolute inset-0 bg-linear-to-t from-ink/40 to-transparent"></div>
                </div>
            </div>
        </div>

        <ol class="border-t border-ink/15 lg:col-span-6 lg:col-start-7">
            @foreach ($expertise['items'] as $item)
                <li @class(['expertise-item border-b border-ink/15', 'is-active' => $loop->first]) data-expertise-item data-reveal data-reveal-delay="{{ min($loop->index, 3) }}">
                    <div class="grid grid-cols-[2.5rem_1fr_auto] items-start gap-x-4 py-7 sm:grid-cols-[3.5rem_1fr_auto] sm:py-9">
                        <span class="pt-2 font-display text-sm tracking-wider text-brass-deep">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <div>
                            <h3 class="expertise-title font-display text-[1.75rem] leading-[1.05] font-medium tracking-[-0.02em] sm:text-[2.25rem] lg:text-[2.6rem]">{{ $item['title'] }}</h3>
                            <p class="mt-3 max-w-md text-[0.95rem] leading-relaxed text-slate">{{ $item['text'] }}</p>
                        </div>
                        <x-icon name="arrow-right" class="expertise-arrow mt-3 size-6 text-brass-deep" />
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</section>
