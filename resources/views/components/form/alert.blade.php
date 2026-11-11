@props([
    'type' => 'status',
    // "light" for paper surfaces (sign-in screens), "dark" for ink surfaces (public site).
    'tone' => 'light',
])

@php
    $isError = $type === 'error';
    $isDark = $tone === 'dark';
@endphp

<div
    role="{{ $isError ? 'alert' : 'status' }}"
    {{ $attributes->class([
        'border-l-2 px-4 py-3 text-sm leading-relaxed admin:rounded-lg admin:border admin:border-l-4',
        'border-brass-deep bg-bone text-ink' => ! $isError && ! $isDark,
        'border-red-700 bg-red-50 text-red-900' => $isError && ! $isDark,
        'border-brass bg-brass/10 text-paper' => ! $isError && $isDark,
        'border-red-400 bg-red-500/10 text-red-100' => $isError && $isDark,
    ]) }}
>
    {{ $slot }}
</div>
