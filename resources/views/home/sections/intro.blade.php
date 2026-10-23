<section id="about" class="relative bg-paper pt-28 pb-20 sm:pt-32 lg:pt-40 lg:pb-28 xl:pt-48" aria-labelledby="about-title">
    <div class="container-site">
        <div class="grid gap-12 lg:grid-cols-12 lg:gap-8">
            <x-section-heading
                class="lg:col-span-6"
                heading-id="about-title"
                :eyebrow="$intro['eyebrow']"
                :title="$intro['title']"
            />

            <div class="lg:col-span-5 lg:col-start-8 lg:pt-14">
                @foreach ($intro['paragraphs'] as $paragraph)
                    <p @class(['text-base leading-relaxed text-slate sm:text-[1.0625rem]', 'mt-5' => ! $loop->first, 'text-ink' => $loop->first]) data-reveal data-reveal-delay="{{ $loop->iteration }}">{{ $paragraph }}</p>
                @endforeach

                <dl class="mt-10 grid gap-px border-y border-ink/10 bg-ink/10 sm:grid-cols-3" data-reveal data-reveal-delay="3">
                    @foreach ($intro['pillars'] as $pillar)
                        <div class="bg-paper py-5 sm:px-5 sm:first:pl-0">
                            <dt class="font-display text-[0.95rem] font-medium">{{ $pillar['title'] }}</dt>
                            <dd class="mt-2 text-sm leading-relaxed text-slate">{{ $pillar['text'] }}</dd>
                        </div>
                    @endforeach
                </dl>

                <a href="#{{ $intro['cta']['anchor'] }}" class="link-arrow mt-10 text-ink" data-reveal data-reveal-delay="4">
                    <span>{{ $intro['cta']['label'] }}</span>
                    <x-icon name="arrow-right" class="size-4" />
                </a>
            </div>
        </div>

        {{-- Image composition --}}
        <div class="relative mt-20 pb-16 sm:mt-24 lg:mt-32 lg:pb-24">
            <div class="relative overflow-hidden bg-bone lg:w-[72%]" data-reveal="clip">
                <div class="relative aspect-[4/3] sm:aspect-[16/10]">
                    <div class="absolute inset-x-0 -top-[12%] h-[124%]" data-parallax="0.06">
                        <x-picture
                            :name="$intro['image']['image']"
                            :alt="$intro['image']['alt']"
                            sizes="(min-width: 1024px) 72vw, 100vw"
                            class="h-full w-full"
                            img-class="h-full w-full object-cover"
                        />
                    </div>
                </div>
            </div>

            <div class="relative z-10 -mt-20 ml-auto w-[68%] sm:-mt-32 sm:w-[46%] lg:absolute lg:right-0 lg:bottom-0 lg:mt-0 lg:w-[36%]">
                <div data-reveal data-reveal-delay="2">
                    <figure class="animate-float-slower">
                        <div class="overflow-hidden border-[6px] border-paper shadow-[0_40px_70px_-35px_rgb(12_13_14/0.55)] sm:border-8">
                            <x-picture
                                :name="$intro['floating_image']['image']"
                                :alt="$intro['floating_image']['alt']"
                                sizes="(min-width: 1024px) 36vw, (min-width: 640px) 46vw, 68vw"
                                class="aspect-[4/3]"
                                img-class="h-full w-full object-cover"
                            />
                        </div>
                        <figcaption class="mt-4 flex flex-col gap-2 px-1 sm:flex-row sm:items-baseline sm:gap-4">
                            <span class="eyebrow shrink-0 text-[0.65rem] text-brass-deep">{{ $intro['floating_caption']['label'] }}</span>
                            <span class="text-sm text-slate">{{ $intro['floating_caption']['text'] }}</span>
                        </figcaption>
                    </figure>
                </div>
            </div>
        </div>
    </div>
</section>
