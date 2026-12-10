<span {{ $attributes->class('inline-flex items-center gap-3') }}>
    @if ($logoUrl)
        {{-- The uploaded logo sits on a white tile, so a dark logo stays visible on the dark website. --}}
        <img
            src="{{ $logoUrl }}"
            alt=""
            @class(['shrink-0 rounded-md bg-white object-contain p-0.5 ring-1 ring-black/10', 'size-8' => $size === 'md', 'size-10' => $size === 'lg'])
        >
    @else
        <svg viewBox="0 0 32 32" @class(['shrink-0', 'size-8' => $size === 'md', 'size-10' => $size === 'lg']) fill="none" aria-hidden="true" focusable="false">
            <rect x="1" y="1" width="30" height="30" stroke="currentColor" stroke-width="1.5" />
            <path d="M11 25V8h12M11 16.5h8.5" stroke="currentColor" stroke-width="2.5" stroke-linecap="square" />
            <rect x="21.5" y="21.5" width="3" height="3" class="fill-brass" />
        </svg>
    @endif
    <span @class([
        'font-display font-semibold uppercase leading-none tracking-[0.32em]',
        'text-[0.95rem]' => $size === 'md',
        'text-lg' => $size === 'lg',
    ])>{{ config('site.name') }}</span>
</span>
