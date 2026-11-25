{{-- Classes used for the series slots (kept literal so the stylesheet build sees them):
     stroke-series-1 stroke-series-2 stroke-series-3 stroke-series-4 fill-series-1 fill-series-2 fill-series-3 fill-series-4
     fill-series-1/10 fill-series-2/10 fill-series-3/10 fill-series-4/10 bg-series-1 bg-series-2 bg-series-3 bg-series-4 --}}
<figure {{ $attributes->class(['min-w-0']) }}>
    @if (count($lines) > 1)
        <ul class="mb-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-ink-2" aria-label="Legend">
            @foreach ($lines as $line)
                <li class="inline-flex items-center gap-2">
                    <span class="h-0.5 w-4 rounded-full {{ $line['swatch'] }}" aria-hidden="true"></span>{{ $line['label'] }}
                </li>
            @endforeach
        </ul>
    @endif

    <div class="-mx-1 overflow-x-auto px-1">
        <svg viewBox="0 0 {{ $width }} {{ $height }}" class="h-auto w-full min-w-[34rem]" role="img" aria-label="{{ $caption }}">
            @foreach ($ticks as $tick)
                <line x1="{{ $plotLeft }}" x2="{{ $plotRight }}" y1="{{ $tick['y'] }}" y2="{{ $tick['y'] }}" class="stroke-ink/8" stroke-width="1" shape-rendering="crispEdges" />
                <text x="{{ $plotLeft - 10 }}" y="{{ $tick['y'] }}" dy="0.32em" text-anchor="end" class="fill-ink-3 text-[11px] tabular-nums">{{ $tick['label'] }}</text>
            @endforeach

            @foreach ($lines as $line)
                <path d="{{ $line['area'] }}" class="{{ $line['fill'] }}" />
            @endforeach

            @foreach ($lines as $line)
                <path d="{{ $line['line'] }}" fill="none" class="{{ $line['stroke'] }}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" />
                @if ($line['points'] !== [])
                    @php $end = end($line['points']); @endphp
                    <circle cx="{{ $end['x'] }}" cy="{{ $end['y'] }}" r="4" class="{{ $line['dot'] }} stroke-white" stroke-width="2" />
                @endif
            @endforeach

            @foreach ($periods as $period)
                <g class="sa-chart-point" tabindex="0" role="img" aria-label="{{ $period['tooltip'] }}" data-chart-tooltip="{{ $period['tooltip'] }}">
                    <rect x="{{ $period['hitX'] }}" y="{{ 4 }}" width="{{ $period['hitWidth'] }}" height="{{ $baseline - 4 }}" fill="transparent" class="sa-chart-hit" rx="6" />
                    <line x1="{{ $period['x'] }}" x2="{{ $period['x'] }}" y1="{{ 8 }}" y2="{{ $baseline }}" class="sa-chart-guide stroke-ink/25" stroke-width="1" />
                    @foreach ($period['dots'] as $dot)
                        <circle cx="{{ $dot['x'] }}" cy="{{ $dot['y'] }}" r="4.5" class="sa-chart-dot {{ $dot['class'] }} stroke-white" stroke-width="2" />
                    @endforeach
                </g>
                @if ($period['showLabel'])
                    <text x="{{ $period['x'] }}" y="{{ $height - 10 }}" text-anchor="middle" class="fill-ink-3 text-[11px]" aria-hidden="true">{{ $period['label'] }}</text>
                @endif
            @endforeach

            <line x1="{{ $plotLeft }}" x2="{{ $plotRight }}" y1="{{ $baseline }}" y2="{{ $baseline }}" class="stroke-ink/20" stroke-width="1" shape-rendering="crispEdges" />
        </svg>
    </div>

    <details class="group mt-3">
        <summary class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg text-xs font-semibold text-ink-3 transition hover:text-ink">
            <x-icon name="chevron-down" class="sa-chevron size-3.5 transition-transform" />View as table
        </summary>
        <div class="mt-3 overflow-x-auto rounded-2xl bg-white/50 ring-1 ring-line">
            <table class="sa-table">
                <caption class="sr-only">{{ $caption }}</caption>
                <thead>
                    <tr>
                        <th scope="col">Period</th>
                        @foreach ($series as $item)
                            <th scope="col" class="num">{{ $item['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <th scope="row" class="px-4 py-2 text-left font-medium">{{ $row['label'] }}</th>
                            @foreach ($series as $item)
                                <td class="num">{{ $format((float) ($row[$item['key']] ?? 0)) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</figure>
