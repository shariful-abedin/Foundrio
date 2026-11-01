<figure {{ $attributes->class('min-w-0') }}>
    @if (count($series) > 1)
        <ul class="mb-4 flex flex-wrap gap-x-6 gap-y-2 text-sm text-paper/70" aria-label="Legend">
            @foreach ($series as $item)
                <li class="flex items-center gap-2">
                    <svg class="size-3 shrink-0" viewBox="0 0 12 12" aria-hidden="true"><rect width="12" height="12" rx="2" class="{{ $item['class'] }}" /></svg>
                    {{ $item['label'] }}
                </li>
            @endforeach
        </ul>
    @endif

    {{-- Wide enough to keep the axis text legible; scrolls sideways on small screens. --}}
    <div class="overflow-x-auto">
        <svg viewBox="0 0 {{ $width }} {{ $height }}" class="h-auto w-full min-w-[34rem]" role="img" aria-label="{{ $caption }}">
            <g class="text-paper/45" font-size="11" fill="currentColor">
                @foreach ($ticks as $tick)
                    <line x1="{{ $plotLeft }}" x2="{{ $plotRight }}" y1="{{ $tick['y'] }}" y2="{{ $tick['y'] }}" stroke="currentColor" stroke-opacity="{{ $loop->first ? '0.5' : '0.18' }}" stroke-width="1" />
                    <text x="{{ $plotLeft - 8 }}" y="{{ $tick['y'] + 4 }}" text-anchor="end">{{ $tick['label'] }}</text>
                @endforeach
            </g>

            @foreach ($groups as $group)
                <g class="chart-point" tabindex="0" data-chart-tooltip="{{ $group['tooltip'] }}" aria-label="{{ $group['tooltip'] }}">
                    <rect class="chart-hit" x="{{ $group['x'] }}" y="0" width="{{ $group['width'] }}" height="{{ $baseline }}" fill="transparent" />
                    @foreach ($group['bars'] as $bar)
                        <path class="chart-mark {{ $bar['class'] }}" d="{{ $bar['path'] }}" />
                    @endforeach
                    <text x="{{ $group['x'] + $group['width'] / 2 }}" y="{{ $height - 8 }}" text-anchor="middle" font-size="11" class="fill-paper/55">{{ $group['label'] }}</text>
                </g>
            @endforeach
        </svg>
    </div>

    <details class="mt-4 text-sm">
        <summary class="cursor-pointer text-paper/60 transition-colors hover:text-paper">Show data table</summary>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full min-w-[24rem] text-left">
                <caption class="sr-only">{{ $caption }}</caption>
                <thead class="text-[0.68rem] tracking-[0.18em] text-paper/55 uppercase">
                    <tr>
                        <th scope="col" class="py-2 pr-4 font-medium">Period</th>
                        @foreach ($series as $item)
                            <th scope="col" class="py-2 pr-4 text-right font-medium">{{ $item['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-paper/8">
                    @foreach ($rows as $row)
                        <tr>
                            <th scope="row" class="py-2 pr-4 font-normal text-paper/75">{{ $row['label'] }}</th>
                            @foreach ($series as $item)
                                <td class="py-2 pr-4 text-right tabular-nums">{{ $format((float) $row[$item['key']]) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</figure>
