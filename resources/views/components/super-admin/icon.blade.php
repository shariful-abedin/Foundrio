@props([
    'name',
    'stroke' => 1.6,
])

{{-- Icons only the Super Admin panel uses; anything else comes from the shared x-icon set. --}}
@php
    $own = ['key', 'lock', 'cog', 'database', 'menu', 'close', 'check-circle', 'x-circle', 'trending-up', 'trending-down', 'swap', 'logout', 'external', 'eye', 'upload', 'refresh', 'building', 'sparkle', 'filter', 'trash', 'flag', 'mail-check'];
@endphp

@if (in_array($name, $own, true))
    <svg {{ $attributes->merge(['aria-hidden' => 'true', 'focusable' => 'false']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $stroke }}" stroke-linecap="round" stroke-linejoin="round">
        @switch($name)
            @case('key')
                <circle cx="8" cy="15" r="4" />
                <path d="m10.8 12.2 8.7-8.7M16.5 6.5l2.5 2.5M14 9l2 2" />
                @break
            @case('lock')
                <rect x="5" y="10.5" width="14" height="10" rx="2.5" />
                <path d="M8 10.5V7.5a4 4 0 0 1 8 0v3M12 14.5v2.5" />
                @break
            @case('cog')
                <circle cx="12" cy="12" r="3" />
                <path d="M19.4 14.7a1.6 1.6 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.6 1.6 0 0 0-1.8-.3 1.6 1.6 0 0 0-1 1.5V21a2 2 0 0 1-4 0v-.1a1.6 1.6 0 0 0-1-1.5 1.6 1.6 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.6 1.6 0 0 0 .3-1.8 1.6 1.6 0 0 0-1.5-1H3a2 2 0 0 1 0-4h.1a1.6 1.6 0 0 0 1.5-1 1.6 1.6 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.6 1.6 0 0 0 1.8.3H9a1.6 1.6 0 0 0 1-1.5V3a2 2 0 0 1 4 0v.1a1.6 1.6 0 0 0 1 1.5 1.6 1.6 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.6 1.6 0 0 0-.3 1.8V9a1.6 1.6 0 0 0 1.5 1H21a2 2 0 0 1 0 4h-.1a1.6 1.6 0 0 0-1.5 1z" />
                @break
            @case('database')
                <ellipse cx="12" cy="5.5" rx="7.5" ry="2.75" />
                <path d="M4.5 5.5v6.5c0 1.5 3.4 2.75 7.5 2.75s7.5-1.25 7.5-2.75V5.5M4.5 12v6.5c0 1.5 3.4 2.75 7.5 2.75s7.5-1.25 7.5-2.75V12" />
                @break
            @case('menu')
                <path d="M4 7h16M4 12h16M4 17h10" />
                @break
            @case('close')
                <path d="M6 6l12 12M18 6 6 18" />
                @break
            @case('check-circle')
                <circle cx="12" cy="12" r="8.5" />
                <path d="m8.5 12.2 2.4 2.4 4.6-4.9" />
                @break
            @case('x-circle')
                <circle cx="12" cy="12" r="8.5" />
                <path d="m9.5 9.5 5 5M14.5 9.5l-5 5" />
                @break
            @case('trending-up')
                <path d="m4 16 5.5-5.5 3.5 3.5L20 7M14.5 7H20v5.5" />
                @break
            @case('trending-down')
                <path d="m4 8 5.5 5.5 3.5-3.5L20 17M14.5 17H20v-5.5" />
                @break
            @case('swap')
                <path d="M7 4 3.5 7.5 7 11M3.5 7.5h13M17 13l3.5 3.5L17 20M20.5 16.5h-13" />
                @break
            @case('logout')
                <path d="M14 4h5.5v16H14M9.5 8 5.5 12l4 4M5.5 12H15" />
                @break
            @case('external')
                <path d="M13.5 5H19v5.5M19 5l-8.5 8.5M17 14v4.5a1.5 1.5 0 0 1-1.5 1.5h-10A1.5 1.5 0 0 1 4 18.5v-10A1.5 1.5 0 0 1 5.5 7H10" />
                @break
            @case('eye')
                <path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z" />
                <circle cx="12" cy="12" r="2.75" />
                @break
            @case('upload')
                <path d="M12 15.5V4M7.5 8.5 12 4l4.5 4.5M4.5 15v3.5A1.5 1.5 0 0 0 6 20h12a1.5 1.5 0 0 0 1.5-1.5V15" />
                @break
            @case('refresh')
                <path d="M19.5 12a7.5 7.5 0 1 1-2.2-5.3M19.5 4.5v4h-4" />
                @break
            @case('building')
                <path d="M4.5 20.5V5.5l8-2v17M12.5 9.5h7v11M2.5 20.5h19M7.5 8.5h2M7.5 12h2M7.5 15.5h2M15.5 13h1.5M15.5 16.5h1.5" />
                @break
            @case('sparkle')
                <path d="M12 3.5 13.8 10.2 20.5 12l-6.7 1.8L12 20.5l-1.8-6.7L3.5 12l6.7-1.8z" />
                @break
            @case('filter')
                <path d="M4 5.5h16l-6.2 7.3v5.4l-3.6 2v-7.4z" />
                @break
            @case('trash')
                <path d="M4.5 7h15M9.5 7V4.5h5V7M6.5 7l1 13h9l1-13M10.5 11v5.5M13.5 11v5.5" />
                @break
            @case('flag')
                <path d="M5.5 21V4.5M5.5 4.5h11l-2 4 2 4h-11" />
                @break
            @case('mail-check')
                <path d="M20.5 12V6.5A1.5 1.5 0 0 0 19 5H5a1.5 1.5 0 0 0-1.5 1.5v11A1.5 1.5 0 0 0 5 19h7.5M3.5 7l8.5 6 8.5-6M15 18l2 2 4-4.5" />
                @break
        @endswitch
    </svg>
@else
    <x-icon :name="$name" :stroke="$stroke" {{ $attributes }} />
@endif
