<section id="why-us" class="bg-paper py-24 sm:py-28 lg:py-36" aria-labelledby="strengths-title">
    <div class="container-site">
        <x-section-heading
            class="max-w-3xl"
            heading-id="strengths-title"
            :eyebrow="$strengths['eyebrow']"
            :title="$strengths['title']"
        />

        <ul class="mt-16 grid gap-px border-y border-ink/12 bg-ink/12 sm:grid-cols-2 lg:mt-20 lg:grid-cols-3">
            @foreach ($strengths['items'] as $strength)
                <li class="group relative bg-paper p-7 sm:p-9 lg:p-11" data-reveal data-reveal-delay="{{ $loop->index % 3 }}">
                    <span class="absolute inset-x-0 top-0 h-px origin-left scale-x-0 bg-brass-deep transition-transform duration-700 ease-architect group-hover:scale-x-100" aria-hidden="true"></span>
                    <div class="flex items-center justify-between">
                        <x-icon :name="$strength['icon']" :stroke="1.2" class="size-9 text-brass-deep transition-transform duration-700 ease-architect group-hover:-translate-y-1" />
                        <span class="font-display text-xs tracking-wider text-concrete">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    </div>
                    <h3 class="mt-10 font-display text-[1.45rem] leading-tight font-medium tracking-tight">{{ $strength['title'] }}</h3>
                    <p class="mt-3 text-[0.95rem] leading-relaxed text-slate">{{ $strength['text'] }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</section>
