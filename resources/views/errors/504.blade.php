@extends('errors::page', ['code' => 504, 'retryable' => true])

@section('label', 'Gateway Timeout')

@section('heading')The Delivery Is <em>Running Late.</em>@endsection

@section('message', 'An upstream service took too long to respond. Please wait a moment and try again.')

@section('sheet', 'Material Hoist')

@section('illustration')
    <svg viewBox="0 0 480 360" xmlns="http://www.w3.org/2000/svg" focusable="false">
        {{-- Ground --}}
        <path class="error-page-ill-line" d="M24 318H456" />
        <path class="error-page-ill-thin" d="M48 318l-8 10M88 318l-8 10M128 318l-8 10M168 318l-8 10M208 318l-8 10M248 318l-8 10M288 318l-8 10M328 318l-8 10M368 318l-8 10M408 318l-8 10M448 318l-8 10" />

        {{-- Lattice towers --}}
        <path class="error-page-ill-line" d="M60 318V110M80 318V110M400 318V110M420 318V110" />
        <path class="error-page-ill-thin" d="M60 318L80 292L60 266L80 240L60 214L80 188L60 162L80 136L60 110M400 318L420 292L400 266L420 240L400 214L420 188L400 162L420 136L400 110" />
        <path class="error-page-ill-line" d="M54 110h32M394 110h32" />
        <circle class="error-page-ill-panel-accent" cx="70" cy="104" r="7" />
        <circle class="error-page-ill-panel-accent" cx="410" cy="104" r="7" />

        {{-- Cables --}}
        <path class="error-page-ill-line" d="M70 104Q240 156 410 104" />
        <path class="error-page-ill-guide" d="M70 116Q240 168 410 116" />

        {{-- Stalled cargo carrier --}}
        <g class="error-page-anim-sway">
            <path class="error-page-ill-line" d="M240 130V162M228 140h24" />
            <circle class="error-page-ill-panel" cx="240" cy="130" r="5" />
            <rect class="error-page-ill-panel" x="204" y="162" width="72" height="52" rx="4" />
            <path class="error-page-ill-panel-accent" d="M214 176h22v28h-22zM244 176h22v28h-22z" />
            <text class="error-page-ill-label" x="240" y="228" text-anchor="middle">IN TRANSIT</text>
        </g>

        {{-- Clock --}}
        <circle class="error-page-ill-panel" cx="240" cy="56" r="28" />
        <path class="error-page-ill-thin" d="M240 32v5M240 75v5M216 56h5M259 56h5" />
        <path class="error-page-ill-accent error-page-anim-hand" d="M240 56V38" />
        <path class="error-page-ill-line" d="M240 56h11" />
        <circle class="error-page-ill-fill-accent" cx="240" cy="56" r="3" />

        {{-- Waiting crates --}}
        <rect class="error-page-ill-panel" x="300" y="282" width="36" height="36" />
        <rect class="error-page-ill-panel-accent" x="340" y="294" width="28" height="24" />
        <path class="error-page-ill-thin" d="M300 282l36 36M336 282l-36 36" />
    </svg>
@endsection
