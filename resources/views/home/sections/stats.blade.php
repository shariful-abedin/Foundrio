<section class="bg-paper pb-24 lg:pb-32" aria-labelledby="stats-title">
    <div class="container-site">
        <h2 id="stats-title" class="sr-only">Company at a glance</h2>

        <dl class="grid grid-cols-2 gap-x-6 gap-y-12 border-t border-ink/15 pt-12 lg:grid-cols-4 lg:gap-x-8 lg:pt-16">
            @foreach ($stats['items'] as $stat)
                <div class="flex flex-col-reverse justify-end gap-4 border-l border-ink/10 pl-5 sm:pl-6" data-reveal data-reveal-delay="{{ $loop->index }}">
                    <dt class="max-w-[14rem] text-sm leading-snug text-slate">{{ $stat['label'] }}</dt>
                    <dd class="font-display text-[clamp(2.75rem,6vw,5.25rem)] leading-none font-medium tracking-[-0.04em] text-ink">
                        <span class="sr-only">{{ $stat['value'] }}{{ $stat['suffix'] }}</span>
                        <span aria-hidden="true"><span class="tabular-nums" data-counter="{{ $stat['value'] }}">{{ $stat['value'] }}</span><span class="text-brass-deep">{{ $stat['suffix'] }}</span></span>
                    </dd>
                </div>
            @endforeach
        </dl>

        @if ($stats['placeholder'])
            <x-placeholder-note class="mt-10">{{ $stats['note'] }}</x-placeholder-note>
        @endif
    </div>
</section>
