@props([
    'eyebrow' => null,
    'title' => [],
    'intro' => null,
])

{{-- Dark opening band for inner pages; it sits behind the fixed, light-on-dark header. --}}
<section class="relative overflow-hidden bg-ink pt-36 pb-16 text-paper sm:pt-40 sm:pb-20 lg:pt-48 lg:pb-24" aria-labelledby="page-title">
    <div class="container-site pointer-events-none absolute inset-0" aria-hidden="true">
        <div class="grid-lines h-full w-full"></div>
    </div>

    <div class="container-site relative grid gap-8 lg:grid-cols-12 lg:items-end lg:gap-8">
        <div class="lg:col-span-7">
            @if ($eyebrow)
                <p class="eyebrow text-brass" data-reveal>{{ $eyebrow }}</p>
            @endif
            <h1 id="page-title" class="heading-section mt-6" data-reveal data-reveal-delay="1">
                @foreach ((array) $title as $line)
                    <span @class(['block', 'heading-accent text-stone' => ! $loop->first])>{{ $line }}</span>
                @endforeach
            </h1>
        </div>

        @if ($intro || $slot->isNotEmpty())
            <div class="lg:col-span-4 lg:col-start-9" data-reveal data-reveal-delay="2">
                @if ($intro)
                    <p class="max-w-md text-base leading-relaxed text-paper/70">{{ $intro }}</p>
                @endif
                {{ $slot }}
            </div>
        @endif
    </div>
</section>
