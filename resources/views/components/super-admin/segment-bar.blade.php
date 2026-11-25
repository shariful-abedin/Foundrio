@props([
    // list<array{label: string, value: int, slot: int}> in fixed order; slot is the series colour 1–4.
    'segments',
    'caption',
    'unit' => 'projects',
])

@php
    $total = array_sum(array_column($segments, 'value'));
    $gap = 4;
    $width = 1000;
    $visible = array_values(array_filter($segments, fn (array $segment): bool => $segment['value'] > 0));
    $available = $width - $gap * max(0, count($visible) - 1);
    $x = 0;
    $rects = [];

    foreach ($visible as $segment) {
        $segmentWidth = $total > 0 ? $available * $segment['value'] / $total : 0;
        $rects[] = [...$segment, 'x' => round($x, 2), 'width' => round(max(0, $segmentWidth), 2)];
        $x += $segmentWidth + $gap;
    }
@endphp

{{-- fill-series-1 fill-series-2 fill-series-3 fill-series-4 bg-series-1 bg-series-2 bg-series-3 bg-series-4 --}}
<figure {{ $attributes->class(['min-w-0']) }}>
    @if ($total === 0)
        <div class="h-3.5 rounded-full bg-ink/8"></div>
    @else
        <svg viewBox="0 0 {{ $width }} 14" preserveAspectRatio="none" class="block h-3.5 w-full overflow-visible" role="img" aria-label="{{ $caption }}">
            @foreach ($rects as $rect)
                <g class="sa-chart-point" tabindex="0" role="img" aria-label="{{ $rect['label'] }}: {{ $rect['value'] }} {{ $unit }}" data-chart-tooltip="{{ $rect['label'] }}: {{ $rect['value'] }} {{ $unit }} ({{ round($rect['value'] / $total * 100) }}%)">
                    <rect x="{{ $rect['x'] }}" y="0" width="{{ $rect['width'] }}" height="14" rx="5" class="sa-chart-bar fill-series-{{ $rect['slot'] }}" />
                </g>
            @endforeach
        </svg>
    @endif

    <ul class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3" aria-label="Legend">
        @foreach ($segments as $segment)
            <li class="flex min-w-0 items-start gap-2.5">
                <span class="mt-1 size-2.5 shrink-0 rounded-[3px] bg-series-{{ $segment['slot'] }}" aria-hidden="true"></span>
                <span class="min-w-0 leading-tight">
                    <span class="block truncate text-sm text-ink-2">{{ $segment['label'] }}</span>
                    <span class="mt-0.5 block text-sm font-semibold text-ink tabular-nums">
                        {{ $segment['value'] }}<span class="ml-1 text-xs font-normal text-ink-3">{{ $total > 0 ? round($segment['value'] / $total * 100).'%' : '—' }}</span>
                    </span>
                </span>
            </li>
        @endforeach
    </ul>
</figure>
