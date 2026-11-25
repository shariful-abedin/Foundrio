@props([
    // list<array{label: string, value: float|int, display: string}>, largest first.
    'items',
    'caption',
    'tone' => 'series',
])

@php $largest = max([0, ...array_column($items, 'value')]); @endphp
<figure {{ $attributes->class(['min-w-0']) }}>
    <figcaption class="sr-only">{{ $caption }}</figcaption>
    <ul class="grid gap-3.5">
        @foreach ($items as $item)
            <li class="grid gap-1.5">
                <div class="flex items-baseline justify-between gap-3 text-sm">
                    <span class="truncate text-ink-2">{{ $item['label'] }}</span>
                    <span class="shrink-0 font-semibold text-ink tabular-nums">{{ $item['display'] }}</span>
                </div>
                <x-super-admin.meter :value="$largest > 0 ? round($item['value'] / $largest * 100) : 0" :label="$item['label'].', relative to the largest'" :tone="$tone" />
            </li>
        @endforeach
    </ul>
</figure>
