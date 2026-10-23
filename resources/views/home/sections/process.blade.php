<section id="process" class="relative overflow-hidden bg-ink py-24 text-paper sm:py-28 lg:py-36" aria-labelledby="process-title">
    <div class="container-site pointer-events-none absolute inset-0" aria-hidden="true">
        <div class="grid-lines h-full w-full"></div>
    </div>

    <div class="container-site relative">
        <x-section-heading
            class="max-w-3xl"
            tone="dark"
            heading-id="process-title"
            :eyebrow="$process['eyebrow']"
            :title="$process['title']"
        />

        <div class="relative mt-16 lg:mt-24">
            {{-- Timeline rail: vertical on small screens, horizontal from lg. --}}
            <div class="absolute top-5 bottom-5 left-5 w-px bg-paper/15 lg:top-5 lg:right-0 lg:bottom-auto lg:left-5 lg:h-px lg:w-auto" aria-hidden="true" data-reveal="line">
                <span class="process-line-fill absolute inset-0 bg-brass"></span>
            </div>

            <ol class="relative grid gap-12 lg:grid-cols-5 lg:gap-8">
                @foreach ($process['steps'] as $step)
                    <li class="relative pl-16 lg:pt-20 lg:pl-0" data-reveal data-reveal-delay="{{ $loop->index + 1 }}">
                        <span class="absolute top-0 left-0 grid size-10 place-items-center rounded-full border border-paper/25 bg-ink font-display text-xs tracking-wider text-brass">
                            {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}
                        </span>
                        <h3 class="font-display text-xl font-medium tracking-[0.12em] uppercase lg:text-[1.35rem]">{{ $step['title'] }}</h3>
                        <p class="mt-3 max-w-xs text-[0.95rem] leading-relaxed text-paper/65">{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
</section>
