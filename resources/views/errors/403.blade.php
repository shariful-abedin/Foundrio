@extends('errors::page', ['code' => 403])

@section('label', 'Access Forbidden')

@section('heading')Restricted <em>Construction Zone.</em>@endsection

@section('message', 'You do not have permission to enter this area. If you believe you should have access, please contact your administrator.')

@section('sheet', 'Restricted Area')

@section('illustration')
    <svg viewBox="0 0 480 360" xmlns="http://www.w3.org/2000/svg" focusable="false">
        <defs>
            <clipPath id="error-page-clip-403">
                <rect x="110" y="214" width="260" height="22" />
                <rect x="110" y="254" width="260" height="16" />
            </clipPath>
        </defs>

        {{-- Ground --}}
        <path class="error-page-ill-line" d="M24 318H456" />
        <path class="error-page-ill-thin" d="M48 318l-8 10M88 318l-8 10M128 318l-8 10M168 318l-8 10M208 318l-8 10M248 318l-8 10M288 318l-8 10M328 318l-8 10M368 318l-8 10M408 318l-8 10M448 318l-8 10" />

        {{-- Restricted area sign --}}
        <path class="error-page-ill-line" d="M170 140V214M310 140V214" />
        <rect class="error-page-ill-panel-accent" x="140" y="62" width="200" height="78" rx="3" />
        <text class="error-page-ill-text" x="240" y="96" text-anchor="middle">RESTRICTED AREA</text>
        <path class="error-page-ill-accent" d="M168 108H312" />
        <text class="error-page-ill-label" x="240" y="126" text-anchor="middle">AUTHORISED PERSONNEL ONLY</text>

        {{-- Barricade --}}
        <path class="error-page-ill-line" d="M126 214L110 318M138 214L154 318M342 214L326 318M354 214L370 318" />
        <rect class="error-page-ill-panel" x="110" y="214" width="260" height="22" />
        <rect class="error-page-ill-panel" x="110" y="254" width="260" height="16" />
        <g clip-path="url(#error-page-clip-403)">
            <path class="error-page-ill-teeth" d="M100 276L146 210M136 276L182 210M172 276L218 210M208 276L254 210M244 276L290 210M280 276L326 210M316 276L362 210M352 276L398 210" />
        </g>
        <rect class="error-page-ill-thin" x="110" y="214" width="260" height="22" />
        <rect class="error-page-ill-thin" x="110" y="254" width="260" height="16" />

        {{-- Warning lamps --}}
        <path class="error-page-ill-line" d="M132 214v-8M348 214v-8" />
        <circle class="error-page-ill-fill-accent error-page-anim-blink" cx="132" cy="199" r="7" />
        <circle class="error-page-ill-fill-accent error-page-anim-blink" cx="348" cy="199" r="7" />

        {{-- Padlock --}}
        <path class="error-page-ill-line" d="M228 250v-14a12 12 0 0 1 24 0v14" />
        <rect class="error-page-ill-panel" x="218" y="248" width="44" height="36" rx="4" />
        <rect class="error-page-ill-panel-accent" x="218" y="248" width="44" height="36" rx="4" />
        <circle class="error-page-ill-fill-accent" cx="240" cy="262" r="4" />
        <path class="error-page-ill-accent" d="M240 266v8" />
    </svg>
@endsection
