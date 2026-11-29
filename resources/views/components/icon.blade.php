@props([
    'name',
    'stroke' => 1.5,
])

<svg {{ $attributes->merge(['aria-hidden' => 'true', 'focusable' => 'false']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $stroke }}" stroke-linecap="round" stroke-linejoin="round">
    @switch($name)
        @case('arrow-right')
            <path d="M4 12h15M13.5 6.5 19 12l-5.5 5.5" />
            @break
        @case('arrow-up-right')
            <path d="M7 17 17 7M8.5 7H17v8.5" />
            @break
        @case('arrow-down')
            <path d="M12 4v15M6.5 13.5 12 19l5.5-5.5" />
            @break
        @case('chevron-down')
            <path d="m6 9 6 6 6-6" />
            @break
        @case('arrow-left')
            <path d="M20 12H5M10.5 6.5 5 12l5.5 5.5" />
            @break
        @case('grid')
            <path d="M4 4h6.5v6.5H4zM13.5 4H20v6.5h-6.5zM4 13.5h6.5V20H4zM13.5 13.5H20V20h-6.5z" />
            @break
        @case('logout')
            <path d="M14 4h5.5v16H14M9.5 8 5.5 12l4 4M5.5 12H15" />
            @break
        @case('search')
            <circle cx="11" cy="11" r="6.5" />
            <path d="m20 20-4.25-4.25" />
            @break
        @case('pause')
            <path d="M9 5.5v13M15 5.5v13" />
            @break
        @case('play')
            <path d="M8 5.5 18.5 12 8 18.5z" />
            @break
        @case('compass')
            <circle cx="12" cy="5" r="1.75" />
            <path d="M12 3.25V1.5M11 6.6 6 21M13 6.6 18 21M7.9 15.5h8.2" />
            @break
        @case('beam')
            <path d="M2 7.5h20M2 17.5h20M2 17.5l5-10 5 10 5-10 5 10" />
            @break
        @case('crane')
            <path d="M7 21V3M3 21h8M3 3h18M7 7l4-4M18 3v6M16.5 9h3v3h-3zM3 3v3h4" />
            @break
        @case('interior')
            <path d="M6 11V8.5A2.5 2.5 0 0 1 8.5 6h7A2.5 2.5 0 0 1 18 8.5V11" />
            <path d="M4 11a2 2 0 0 1 2 2v2.5h12V13a2 2 0 1 1 4 0v5H2v-5a2 2 0 0 1 2-2zM5 18v2M19 18v2" />
            @break
        @case('timeline')
            <path d="M3 3.5v17h18M7 7.5h6M10 11.5h7M8 15.5h5" />
            @break
        @case('consult')
            <path d="M5 3h10l4 4v14H5zM15 3v4h4M8.5 11.5h7M8.5 15h4.5" />
            @break
        @case('precision')
            <circle cx="12" cy="12" r="6.5" />
            <path d="M12 2v5M12 17v5M2 12h5M17 12h5" />
            <circle cx="12" cy="12" r="1" />
            @break
        @case('quality')
            <path d="M4 4h16v16H4z" />
            <path d="m8 12.5 2.75 2.75L16.5 9.5" />
            @break
        @case('innovation')
            <path d="m12 2.5 8.5 4.75v9.5L12 21.5l-8.5-4.75v-9.5zM12 12l8.5-4.75M12 12v9.5M12 12 3.5 7.25" />
            @break
        @case('safety')
            <path d="M4 16.5a8 8 0 0 1 16 0M2.5 16.5h19v2.5h-19zM10 8.75V5.5h4v3.25" />
            @break
        @case('experience')
            <path d="m12 3 9 4.5-9 4.5-9-4.5zM3 12l9 4.5 9-4.5M3 16.5 12 21l9-4.5" />
            @break
        @case('integrated')
            <circle cx="6" cy="6" r="2.5" />
            <circle cx="18" cy="6" r="2.5" />
            <circle cx="12" cy="18" r="2.5" />
            <path d="M8.5 6h7M7.2 8.2l3.6 7.6M16.8 8.2l-3.6 7.6" />
            @break
        @case('pin')
            <path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z" />
            <circle cx="12" cy="9.5" r="2.5" />
            @break
        @case('phone')
            <path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a1 1 0 0 1-1 1A16 16 0 0 1 4 5a1 1 0 0 1 1-1z" />
            @break
        @case('mail')
            <path d="M3 5.5h18v13H3z" />
            <path d="m3 7 9 6 9-6" />
            @break
        @case('clock')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v5l3 2" />
            @break
        @case('info')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5.5M12 7.5v.01" />
            @break
        @case('linkedin')
            <path d="M3.5 3.5h17v17h-17z" />
            <path d="M8 10.5V17M8 7.5v.01M12 17v-6.5M12 13.25a2.75 2.75 0 0 1 5.5 0V17" />
            @break
        @case('facebook')
            <path d="M14.5 8H17V4h-2.5A4.5 4.5 0 0 0 10 8.5V11H7.5v4H10v6h4v-6h2.75l.75-4H14V8.5a.5.5 0 0 1 .5-.5z" />
            @break
        @case('instagram')
            <rect x="3.5" y="3.5" width="17" height="17" rx="5" />
            <circle cx="12" cy="12" r="4" />
            <path d="M17.25 6.75v.01" />
            @break
        @case('youtube')
            <rect x="2.5" y="5.5" width="19" height="13" rx="3.5" />
            <path d="m10 9.25 5 2.75-5 2.75z" />
            @break
        @case('users')
            <circle cx="9" cy="8" r="3.5" />
            <path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.2a6.5 6.5 0 0 1 3.5 5.8" />
            @break
        @case('user')
            <circle cx="12" cy="8" r="4" />
            <path d="M4.5 21a7.5 7.5 0 0 1 15 0" />
            @break
        @case('id-badge')
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <circle cx="9" cy="11" r="2" />
            <path d="M5.8 16.2a3.6 3.6 0 0 1 6.4 0M14.5 10h4M14.5 13.5h3" />
            @break
        @case('shield')
            <path d="M12 3 4.5 6v5.5c0 4.6 3.1 8.2 7.5 9.5 4.4-1.3 7.5-4.9 7.5-9.5V6z" />
            <path d="m9 12 2 2 4-4" />
            @break
        @case('folder')
            <path d="M3 6.5A1.5 1.5 0 0 1 4.5 5h4.6l2 2.5h8.4A1.5 1.5 0 0 1 21 9v9.5a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 18.5z" />
            @break
        @case('tasks')
            <path d="M10 6.5h10M10 12h10M10 17.5h10" />
            <path d="m3.5 6.5 1.5 1.5 2.5-3M3.5 12l1.5 1.5 2.5-3M4 17.5h3" />
            @break
        @case('wallet')
            <path d="M4 6.5h14.5A1.5 1.5 0 0 1 20 8v11a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 19V5.5A2 2 0 0 1 6 3.5h11" />
            <path d="M15.5 13.5h1" />
            @break
        @case('chart')
            <path d="M3.5 3.5v17h17" />
            <path d="M8 16.5v-5M12.5 16.5v-9M17 16.5v-3" />
            @break
        @case('bell')
            <path d="M6 9.5a6 6 0 0 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15.5 6 9.5z" />
            <path d="M10 20.5a2.2 2.2 0 0 0 4 0" />
            @break
        @case('check-square')
            <rect x="3.5" y="3.5" width="17" height="17" rx="1.5" />
            <path d="m8 12 3 3 5-6" />
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14" />
            @break
        @case('edit')
            <path d="M4 20h4L19 9l-4-4L4 16z" />
            <path d="m13.5 6.5 4 4" />
            @break
        @case('paperclip')
            <path d="m20 11.5-8.2 8.2a5 5 0 0 1-7.1-7.1l8.5-8.5a3.3 3.3 0 0 1 4.7 4.7l-8.5 8.5a1.7 1.7 0 0 1-2.4-2.4l7.8-7.8" />
            @break
        @case('download')
            <path d="M12 3.5v12M7 11l5 5 5-5M4 20.5h16" />
            @break
        @case('alert')
            <path d="M12 3.5 2.5 20h19z" />
            <path d="M12 10v4.5M12 17.25v.01" />
            @break
        @case('calendar')
            <rect x="3.5" y="5" width="17" height="15.5" rx="1.5" />
            <path d="M3.5 10h17M8 3v4M16 3v4" />
            @break
    @endswitch
</svg>
