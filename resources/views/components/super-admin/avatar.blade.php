@props([
    'user',
    'size' => 'md',
])

<span {{ $attributes->class([
    'inline-flex shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#efe3cc] to-[#dccaa6] font-display font-semibold text-accent-strong ring-2 ring-white',
    'size-7 text-[0.65rem]' => $size === 'sm',
    'size-9 text-xs' => $size === 'md',
    'size-14 text-lg' => $size === 'lg',
]) }} aria-hidden="true">{{ $user?->initials() ?: '–' }}</span>
