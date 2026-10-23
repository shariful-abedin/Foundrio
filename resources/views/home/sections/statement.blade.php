<section class="relative isolate flex min-h-[78svh] items-end overflow-hidden bg-ink py-20 text-paper sm:py-24 lg:min-h-[88svh] lg:py-32" aria-labelledby="statement-title">
    <div class="absolute inset-0 -z-10">
        <div class="absolute inset-x-0 -top-[14%] h-[128%]" data-parallax="0.12">
            <x-picture
                :name="$statement['image']"
                :alt="$statement['alt']"
                sizes="100vw"
                class="h-full w-full"
                img-class="h-full w-full object-cover"
            />
        </div>
        <div class="absolute inset-0 bg-ink/45" aria-hidden="true"></div>
        <div class="absolute inset-0 bg-linear-to-t from-ink/95 via-ink/40 to-ink/20" aria-hidden="true"></div>
    </div>

    <div class="container-site">
        <h2 id="statement-title" class="heading-statement uppercase">
            <span class="block overflow-hidden pb-[0.05em]">
                <span class="block" data-reveal="rise">{{ $statement['title'][0] }}</span>
            </span>
            <span class="block overflow-hidden pb-[0.08em]">
                <span class="heading-accent text-stone" data-reveal="rise" data-reveal-delay="1">{{ $statement['title'][1] }}</span>
            </span>
        </h2>

        <div class="mt-10 flex flex-col gap-8 border-t border-paper/20 pt-8 sm:flex-row sm:items-center sm:justify-between" data-reveal data-reveal-delay="2">
            <p class="max-w-md text-base leading-relaxed text-paper/75 sm:text-lg">{{ $statement['text'] }}</p>
            <a href="#{{ $statement['cta']['anchor'] }}" class="link-arrow shrink-0 text-paper">
                <span>{{ $statement['cta']['label'] }}</span>
                <x-icon name="arrow-right" class="size-4 text-brass" />
            </a>
        </div>
    </div>
</section>
