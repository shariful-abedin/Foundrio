<section id="careers" class="bg-bone py-20 lg:py-24" aria-labelledby="careers-title">
    <div class="container-site grid gap-8 lg:grid-cols-12 lg:items-center lg:gap-8">
        <div class="lg:col-span-5" data-reveal>
            <p class="eyebrow text-brass-deep">{{ $careers['eyebrow'] }}</p>
            <h2 id="careers-title" class="mt-5 font-display text-[clamp(1.85rem,3.6vw,2.75rem)] leading-[1.05] font-medium tracking-[-0.025em]">{{ $careers['title'] }}</h2>
        </div>
        <p class="max-w-xl text-base leading-relaxed text-slate lg:col-span-4" data-reveal data-reveal-delay="1">{{ $careers['text'] }}</p>
        <div class="lg:col-span-3 lg:justify-self-end" data-reveal data-reveal-delay="2">
            {{-- No careers address is published, so CVs go to the general inbox. --}}
            @php($email = app(\App\Support\FoundrioData::class)->company()['emails'][0] ?? null)
            <x-button :href="$email ? 'mailto:'.$email.'?subject='.rawurlencode('Career enquiry') : route('contact')" variant="dark" class="w-full sm:w-auto">{{ $careers['cta_label'] }}</x-button>
        </div>
    </div>
</section>
