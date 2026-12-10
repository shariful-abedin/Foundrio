@extends('errors::page', ['code' => 502, 'retryable' => true])

@section('label', 'Bad Gateway')

@section('heading')The Bridge Is <em>Temporarily Out.</em>@endsection

@section('message', 'Our server received an invalid response from an upstream service. Please try again in a few moments.')

@section('sheet', 'Span 02')

@section('illustration')
    <svg viewBox="0 0 480 360" xmlns="http://www.w3.org/2000/svg" focusable="false">
        {{-- Ground and water --}}
        <path class="error-page-ill-line" d="M24 318H140M340 318H456" />
        <path class="error-page-ill-thin" d="M48 318l-8 10M88 318l-8 10M128 318l-8 10M368 318l-8 10M408 318l-8 10M448 318l-8 10" />
        <path class="error-page-ill-guide" d="M140 304q10-6 20 0t20 0 20 0 20 0 20 0 20 0 20 0 20 0 20 0 20 0M140 320q10-6 20 0t20 0 20 0 20 0 20 0 20 0 20 0 20 0 20 0 20 0" />

        {{-- Towers at each end --}}
        <rect class="error-page-ill-panel" x="40" y="120" width="70" height="198" />
        <rect class="error-page-ill-panel" x="370" y="120" width="70" height="198" />
        <path class="error-page-ill-thin" d="M52 140h18v16h-18zM80 140h18v16h-18zM52 172h18v16h-18zM80 172h18v16h-18zM52 236h18v16h-18zM80 236h18v16h-18zM382 140h18v16h-18zM410 140h18v16h-18zM382 172h18v16h-18zM410 172h18v16h-18zM382 236h18v16h-18zM410 236h18v16h-18z" />

        {{-- Bridge halves, piers and cables --}}
        <path class="error-page-ill-panel" d="M110 200H200L206 205L198 209L204 212H110Z" />
        <path class="error-page-ill-panel" d="M370 200H280L274 204L282 208L276 212H370Z" />
        <path class="error-page-ill-line" d="M160 212V318M320 212V318M160 200V112M320 200V112" />
        <path class="error-page-ill-thin" d="M160 112L118 200M160 112L138 200M160 112L182 200M160 112L198 200M320 112L282 200M320 112L298 200M320 112L342 200M320 112L362 200" />

        {{-- Fallen deck section --}}
        <path class="error-page-ill-panel-accent" d="M208 300L262 286L266 296L212 310Z" />

        {{-- Attempted connection across the gap --}}
        <path class="error-page-ill-accent-dash error-page-anim-march" d="M204 196Q240 160 276 196" />
        <circle class="error-page-ill-fill-accent error-page-anim-blink" cx="200" cy="192" r="4" />
        <circle class="error-page-ill-fill-accent error-page-anim-blink" cx="280" cy="192" r="4" />
        <text class="error-page-ill-label" x="240" y="152" text-anchor="middle">NO CONNECTION</text>
    </svg>
@endsection
