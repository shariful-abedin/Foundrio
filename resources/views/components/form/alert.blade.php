@props([
    'type' => 'status',
])

<div
    role="{{ $type === 'error' ? 'alert' : 'status' }}"
    {{ $attributes->class([
        'border-l-2 px-4 py-3 text-sm leading-relaxed',
        'border-brass-deep bg-bone text-ink' => $type !== 'error',
        'border-red-700 bg-red-50 text-red-900' => $type === 'error',
    ]) }}
>
    {{ $slot }}
</div>
