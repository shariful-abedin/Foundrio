@props([
    'href',
    'icon' => 'arrow-right',
    // "primary" (brass) for the page's main action, "outline" for secondary ones.
    'variant' => 'primary',
])

<a href="{{ $href }}" {{ $attributes->class([
    'inline-flex min-h-11 items-center justify-center gap-3 px-5 text-[0.72rem] font-medium tracking-[0.16em] whitespace-nowrap uppercase transition-colors duration-300 admin:min-h-10 admin:rounded-lg admin:px-4 admin:text-sm admin:font-semibold admin:tracking-normal admin:normal-case',
    'bg-brass text-ink hover:bg-paper admin:shadow-card admin:hover:bg-brass-deep' => $variant === 'primary',
    'border border-paper/25 text-paper hover:border-brass admin:border-paper/15 admin:bg-charcoal admin:shadow-card admin:hover:border-brass/60' => $variant === 'outline',
]) }}>
    <x-icon :name="$icon" class="size-4 shrink-0" />
    <span>{{ $slot }}</span>
</a>
