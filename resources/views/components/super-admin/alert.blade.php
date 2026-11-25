@props([
    'type' => 'status',
])

@php $isError = $type === 'error'; @endphp
<div
    role="{{ $isError ? 'alert' : 'status' }}"
    {{ $attributes->class([
        'flex animate-rise items-start gap-3 rounded-2xl border px-4 py-3 text-sm leading-relaxed shadow-sm backdrop-blur-xl',
        'border-success/15 bg-success-soft/85 text-[#0b5c3b]' => ! $isError,
        'border-danger/15 bg-danger-soft/90 text-[#8a1a12]' => $isError,
    ]) }}
>
    <x-super-admin.icon :name="$isError ? 'x-circle' : 'check-circle'" class="mt-0.5 size-4.5 shrink-0" />
    <div class="min-w-0">{{ $slot }}</div>
</div>
