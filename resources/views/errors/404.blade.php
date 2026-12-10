@extends('errors::page', ['code' => 404])

@section('label', 'Page Not Found')

@section('heading')Oops! This Page Is <em>Under Construction.</em>@endsection

@section('message', 'The page you are looking for has been moved, removed, or was never built. Let us guide you back to solid ground.')

@section('sheet', 'Level 03')

@section('illustration')
    <svg viewBox="0 0 480 360" xmlns="http://www.w3.org/2000/svg" focusable="false">
        {{-- Ground --}}
        <path class="error-page-ill-line" d="M24 318H456" />
        <path class="error-page-ill-thin" d="M48 318l-8 10M88 318l-8 10M128 318l-8 10M168 318l-8 10M208 318l-8 10M248 318l-8 10M288 318l-8 10M328 318l-8 10M368 318l-8 10M408 318l-8 10M448 318l-8 10" />

        {{-- Tower crane: mast, counter-jib and jib --}}
        <path class="error-page-ill-line" d="M100 318V72M120 318V72" />
        <path class="error-page-ill-thin" d="M100 318L120 296L100 274L120 252L100 230L120 208L100 186L120 164L100 142L120 120L100 98L120 76" />
        <rect class="error-page-ill-panel" x="86" y="306" width="48" height="12" />
        <path class="error-page-ill-line" d="M100 60L110 28L120 60" />
        <path class="error-page-ill-thin" d="M110 28L60 60M110 28L300 60" />
        <path class="error-page-ill-line" d="M56 60H430L436 66L430 72H120M56 60V72H100" />
        <path class="error-page-ill-thin" d="M120 72L136 60L152 72L168 60L184 72L200 60L216 72L232 60L248 72L264 60L280 72L296 60L312 72L328 60L344 72L360 60L376 72L392 60L408 72L424 60" />
        <rect class="error-page-ill-panel-accent" x="60" y="72" width="30" height="22" />
        <rect class="error-page-ill-panel" x="121" y="74" width="20" height="16" rx="2" />
        <rect class="error-page-ill-fill-accent" x="308" y="72" width="16" height="6" />

        {{-- The missing piece, swinging on the hook --}}
        <g class="error-page-anim-swing">
            <path class="error-page-ill-thin" d="M316 78V118" />
            <circle class="error-page-ill-accent" cx="316" cy="122" r="4" />
            <path class="error-page-ill-thin" d="M316 126L296 136M316 126L336 136" />
            <rect class="error-page-ill-panel-accent" x="294" y="136" width="44" height="40" />
            <text class="error-page-ill-text" x="316" y="161" text-anchor="middle">404</text>
        </g>

        {{-- Building frame with an empty top-right bay --}}
        <path class="error-page-ill-line error-page-anim-draw" pathLength="1" d="M200 318V180H293V318M247 318V180M340 318V227M200 273H340M200 227H340" />
        <rect class="error-page-ill-accent-dash error-page-anim-march" x="293" y="180" width="47" height="47" />
        <path class="error-page-ill-thin" d="M212 238h23v24h-23zM259 238h22v24h-22zM305 238h23v24h-23zM212 191h23v24h-23zM259 191h22v24h-22zM212 285h23v24h-23zM305 285h23v24h-23zM259 290h22v28" />

        {{-- Scaffolding --}}
        <path class="error-page-ill-thin" d="M164 318V172M192 318V172M164 281H200M164 244H200M164 207H200M164 176H200M164 318L192 281L164 244L192 207L164 176" />

        {{-- Height dimension --}}
        <path class="error-page-ill-guide" d="M366 318V180M360 180h12M360 318h12" />
        <text class="error-page-ill-label" x="376" y="252">13.5 M</text>

        {{-- Cones --}}
        <path class="error-page-ill-accent" d="M404 318l8-26h6l8 26zM408 306h16" />
        <path class="error-page-ill-accent" d="M432 318l7-20h5l7 20zM435 309h13" />
    </svg>
@endsection
