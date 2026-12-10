@extends('errors::page', ['code' => 408, 'retryable' => true])

@section('label', 'Request Timeout')

@section('heading')The Clock Ran Out <em>on This Request.</em>@endsection

@section('message', 'The server waited too long for your request to finish. Please check your connection and try again.')

@section('sheet', 'Work Paused')

@section('illustration')
    <svg viewBox="0 0 480 360" xmlns="http://www.w3.org/2000/svg" focusable="false">
        {{-- Ground --}}
        <path class="error-page-ill-line" d="M24 318H456" />
        <path class="error-page-ill-thin" d="M48 318l-8 10M88 318l-8 10M128 318l-8 10M168 318l-8 10M208 318l-8 10M248 318l-8 10M288 318l-8 10M328 318l-8 10M368 318l-8 10M408 318l-8 10M448 318l-8 10" />

        {{-- Hourglass --}}
        <rect class="error-page-ill-panel" x="190" y="84" width="100" height="12" rx="2" />
        <rect class="error-page-ill-panel" x="190" y="294" width="100" height="12" rx="2" />
        <path class="error-page-ill-line" d="M200 96V294M280 96V294" />
        <path class="error-page-ill-line" d="M214 96C214 156 236 172 236 195C236 218 214 234 214 294M266 96C266 156 244 172 244 195C244 218 266 234 266 294" />
        <path class="error-page-ill-fill-accent error-page-anim-drain" d="M222 130C226 160 236 176 240 186C244 176 254 160 258 130Z" />
        <path class="error-page-ill-accent-dash error-page-anim-march" d="M240 192V288" />
        <path class="error-page-ill-fill-accent error-page-anim-fill" d="M218 294C224 262 234 252 240 250C246 252 256 262 262 294Z" />

        {{-- Site clock --}}
        <path class="error-page-ill-line" d="M100 214V318" />
        <circle class="error-page-ill-panel" cx="100" cy="170" r="44" />
        <circle class="error-page-ill-thin" cx="100" cy="170" r="36" />
        <path class="error-page-ill-thin" d="M100 134v6M100 200v6M64 170h6M130 170h6M74.5 144.5l4 4M125.5 144.5l-4 4M74.5 195.5l4-4M125.5 195.5l-4-4" />
        <path class="error-page-ill-accent error-page-anim-hand" d="M100 170V140" />
        <path class="error-page-ill-line error-page-anim-hand-slow" d="M100 170h20" />
        <circle class="error-page-ill-fill-accent" cx="100" cy="170" r="4" />

        {{-- Unfinished brick wall --}}
        <path class="error-page-ill-panel" d="M340 298h36v20h-36zM376 298h36v20h-36zM412 298h36v20h-36zM358 278h36v20h-36zM394 278h36v20h-36zM376 258h36v20h-36z" />
        <rect class="error-page-ill-accent-dash" x="412" y="258" width="36" height="20" />
        <text class="error-page-ill-label" x="394" y="244" text-anchor="middle">ON HOLD</text>
    </svg>
@endsection
