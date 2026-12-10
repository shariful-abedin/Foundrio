@extends('errors::page', ['code' => 429, 'retryable' => true])

@section('label', 'Too Many Requests')

@section('heading')Too Much Traffic <em>at the Gate.</em>@endsection

@section('message', 'You have sent too many requests in a short time. Please wait a moment before trying again.')

@section('sheet', 'Gate Control')

@section('illustration')
    <svg viewBox="0 0 480 360" xmlns="http://www.w3.org/2000/svg" focusable="false">
        {{-- Ground --}}
        <path class="error-page-ill-line" d="M24 318H456" />
        <path class="error-page-ill-thin" d="M48 318l-8 10M88 318l-8 10M128 318l-8 10M168 318l-8 10M208 318l-8 10M248 318l-8 10M288 318l-8 10M328 318l-8 10M368 318l-8 10M408 318l-8 10M448 318l-8 10" />

        {{-- Traffic light --}}
        <path class="error-page-ill-line" d="M400 200V318" />
        <rect class="error-page-ill-panel" x="378" y="86" width="44" height="114" rx="8" />
        <circle class="error-page-ill-fill-accent error-page-anim-blink" cx="400" cy="110" r="12" />
        <circle class="error-page-ill-fill-dim" cx="400" cy="143" r="12" />
        <circle class="error-page-ill-fill-dim" cx="400" cy="176" r="12" />
        <path class="error-page-ill-thin" d="M378 98h-8M378 131h-8M378 164h-8" />

        {{-- Lowered barrier arm --}}
        <rect class="error-page-ill-panel" x="388" y="236" width="24" height="32" rx="3" />
        <rect class="error-page-ill-panel" x="262" y="244" width="126" height="10" />
        <path class="error-page-ill-fill-accent" d="M270 244h14v10h-14zM298 244h14v10h-14zM326 244h14v10h-14zM354 244h14v10h-14z" />
        <text class="error-page-ill-label" x="324" y="232" text-anchor="middle">PLEASE WAIT</text>

        {{-- Queue of trucks --}}
        <g class="error-page-anim-float">
            <rect class="error-page-ill-panel-accent" x="180" y="268" width="42" height="28" rx="2" />
            <path class="error-page-ill-panel" d="M224 300V280h12l8 10v10Z" />
            <path class="error-page-ill-line" d="M180 300h64" />
            <circle class="error-page-ill-panel" cx="192" cy="308" r="9" />
            <circle class="error-page-ill-panel" cx="234" cy="308" r="9" />
        </g>
        <g class="error-page-anim-float-late">
            <rect class="error-page-ill-panel-accent" x="104" y="268" width="42" height="28" rx="2" />
            <path class="error-page-ill-panel" d="M148 300V280h12l8 10v10Z" />
            <path class="error-page-ill-line" d="M104 300h64" />
            <circle class="error-page-ill-panel" cx="116" cy="308" r="9" />
            <circle class="error-page-ill-panel" cx="158" cy="308" r="9" />
        </g>
        <g class="error-page-anim-float-later">
            <rect class="error-page-ill-panel-accent" x="28" y="268" width="42" height="28" rx="2" />
            <path class="error-page-ill-panel" d="M72 300V280h12l8 10v10Z" />
            <path class="error-page-ill-line" d="M28 300h64" />
            <circle class="error-page-ill-panel" cx="40" cy="308" r="9" />
            <circle class="error-page-ill-panel" cx="82" cy="308" r="9" />
        </g>

        {{-- Rate gauge --}}
        <path class="error-page-ill-line" d="M150 196a60 60 0 0 1 120 0" />
        <path class="error-page-ill-accent" d="M236 147a60 60 0 0 1 34 49" />
        <path class="error-page-ill-thin" d="M150 196h10M260 196h10M210 136v10M168 154l7 7M252 154l-7 7" />
        <path class="error-page-ill-accent error-page-anim-needle" d="M210 196L246 160" />
        <circle class="error-page-ill-fill-accent" cx="210" cy="196" r="5" />
        <text class="error-page-ill-label" x="210" y="218" text-anchor="middle">REQUESTS / MIN</text>
    </svg>
@endsection
