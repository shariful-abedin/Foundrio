@props([
    'value',
    'label',
    // series | accent | success | warning | danger | auto (by value, for budget use)
    'tone' => 'series',
])

@php
    $value = max(0, (int) $value);
    $class = match ($tone === 'auto' ? ($value > 100 ? 'danger' : ($value >= 85 ? 'warning' : 'success')) : $tone) {
        'accent' => 'sa-meter-accent',
        'success' => 'sa-meter-success',
        'warning' => 'sa-meter-warning',
        'danger' => 'sa-meter-danger',
        'series-2' => 'sa-meter-series-2',
        default => '',
    };
@endphp

<progress {{ $attributes->class(['sa-meter', $class]) }} max="100" value="{{ min(100, $value) }}" aria-label="{{ $label }}: {{ $value }}%">{{ $value }}%</progress>
