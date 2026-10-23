@props([
    'href',
    'active' => false,
    'count' => null,
])

<a
    href="{{ $href }}"
    @if ($active) aria-current="true" @endif
    {{ $attributes->class([
        'inline-flex min-h-11 items-center gap-3 border px-4 text-[0.72rem] font-medium tracking-[0.16em] uppercase transition-colors duration-300',
        'border-ink bg-ink text-paper' => $active,
        'border-ink/20 text-ink hover:border-ink' => ! $active,
    ]) }}
>
    <span>{{ $slot }}</span>
    @if ($count !== null)
        <span @class(['tabular-nums', 'text-brass' => $active, 'text-slate' => ! $active])>{{ $count }}</span>
    @endif
</a>
