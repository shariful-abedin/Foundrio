@props([
    // Rows as label => value; drawn as horizontal bars sharing one scale.
    'items',
    // Optional formatter for the printed value, e.g. a currency closure.
    'format' => null,
    // Extra class on every bar: "meter-series-2" or "meter-success" to change its colour.
    'meterClass' => '',
    'caption' => null,
])

@php
    $max = max(1, ...(array_values($items) ?: [0]));
    $display = fn (int|float $value): string => $format ? $format($value) : number_format($value);
@endphp

{{-- Label and value on one line with the bar beneath, so the bar keeps its length in narrow panels.
     grid-cols-1 caps the column at the panel width so long labels truncate instead of overflowing. --}}
<ul {{ $attributes->class('grid grid-cols-1 gap-4') }} @if ($caption) aria-label="{{ $caption }}" @endif>
    @foreach ($items as $label => $value)
        <li class="grid grid-cols-1 gap-2 text-sm">
            <div class="flex items-baseline justify-between gap-4">
                <span class="min-w-0 truncate text-paper/75">{{ $label }}</span>
                <span class="shrink-0 font-medium tabular-nums">{{ $display($value) }}</span>
            </div>
            <progress class="meter {{ $meterClass }}" max="{{ $max }}" value="{{ $value }}" aria-label="{{ $label }}: {{ $display($value) }}">{{ $display($value) }}</progress>
        </li>
    @endforeach
</ul>
