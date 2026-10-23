@php
    $company = app(\App\Support\FoundrioData::class)->company();
    $email = $company['emails'][0] ?? null;
@endphp

<section id="contact" class="relative isolate overflow-hidden bg-ink py-24 text-paper sm:py-32 lg:py-40" aria-labelledby="contact-title">
    <div class="absolute inset-0 -z-10" aria-hidden="true">
        <x-picture
            :name="$cta['image']"
            sizes="100vw"
            class="h-full w-full opacity-35"
            img-class="h-full w-full object-cover"
        />
        <div class="absolute inset-0 bg-linear-to-r from-ink via-ink/85 to-ink/50"></div>
        <div class="container-site absolute inset-0">
            <div class="grid-lines h-full w-full"></div>
        </div>
    </div>

    <div class="container-site grid gap-16 lg:grid-cols-12 lg:gap-8">
        <div class="lg:col-span-7">
            <p class="eyebrow text-brass" data-reveal>{{ $cta['eyebrow'] }}</p>
            <h2 id="contact-title" class="heading-statement mt-8 uppercase">
                <span class="block overflow-hidden pb-[0.05em]">
                    <span class="block" data-reveal="rise" data-reveal-delay="1">{{ $cta['title'][0] }}</span>
                </span>
                <span class="block overflow-hidden pb-[0.08em]">
                    <span class="heading-accent text-stone" data-reveal="rise" data-reveal-delay="2">{{ $cta['title'][1] }}</span>
                </span>
            </h2>
            <p class="mt-8 max-w-xl text-base leading-relaxed text-paper/75 sm:text-lg" data-reveal data-reveal-delay="3">{{ $cta['text'] }}</p>
            <div class="mt-10" data-reveal data-reveal-delay="4">
                <x-button :href="$email ? 'mailto:'.$email.'?subject='.rawurlencode('New project enquiry') : route('contact')" variant="primary" class="w-full sm:w-auto">{{ $cta['button'] }}</x-button>
            </div>
        </div>

        <div class="lg:col-span-4 lg:col-start-9 lg:self-end" data-reveal data-reveal-delay="3">
            <dl class="divide-y divide-paper/12 border-y border-paper/12">
                @if ($company['phone'])
                    <div class="grid gap-1 py-5">
                        <dt class="text-[0.7rem] font-medium tracking-[0.24em] text-paper/55 uppercase">Call</dt>
                        <dd><a href="tel:{{ $company['phoneInternational'] }}" class="font-display text-xl font-medium transition-colors hover:text-brass">{{ $company['phone'] }}</a></dd>
                    </div>
                @endif
                @if ($email)
                    <div class="grid gap-1 py-5">
                        <dt class="text-[0.7rem] font-medium tracking-[0.24em] text-paper/55 uppercase">Email</dt>
                        <dd><a href="mailto:{{ $email }}" class="font-display text-xl font-medium break-all transition-colors hover:text-brass">{{ $email }}</a></dd>
                    </div>
                @endif
                @if ($company['address'])
                    <div class="grid gap-1 py-5">
                        <dt class="text-[0.7rem] font-medium tracking-[0.24em] text-paper/55 uppercase">Visit</dt>
                        <dd class="text-paper/80">{{ $company['address'] }}</dd>
                    </div>
                @endif
            </dl>
        </div>
    </div>
</section>
