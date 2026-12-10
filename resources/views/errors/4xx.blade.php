{{-- Fallback for any client error (4xx) without its own page. --}}
@php
    $fallbackCode = isset($exception) && method_exists($exception, 'getStatusCode') ? (int) $exception->getStatusCode() : 400;
    $fallbackCode = $fallbackCode >= 400 && $fallbackCode < 500 ? $fallbackCode : 400;
@endphp

@extends('errors::page', ['code' => $fallbackCode])

@section('label', \Symfony\Component\HttpFoundation\Response::$statusTexts[$fallbackCode] ?? 'Client Error')

@section('heading')Something Doesn't <em>Measure Up.</em>@endsection

@section('message', 'We could not complete this request. Please check the address or what you submitted, then try again.')

@section('sheet', 'Site Survey')

@section('illustration')
    <svg viewBox="0 0 480 360" xmlns="http://www.w3.org/2000/svg" focusable="false">
        {{-- Ground --}}
        <path class="error-page-ill-line" d="M24 318H456" />
        <path class="error-page-ill-thin" d="M48 318l-8 10M88 318l-8 10M128 318l-8 10M168 318l-8 10M208 318l-8 10M248 318l-8 10M288 318l-8 10M328 318l-8 10M368 318l-8 10M408 318l-8 10M448 318l-8 10" />

        {{-- Surveyor's level on a tripod --}}
        <path class="error-page-ill-line" d="M160 176L110 318M160 176V318M160 176L210 318" />
        <path class="error-page-ill-thin" d="M128 268h64" />
        <rect class="error-page-ill-panel" x="136" y="150" width="48" height="26" rx="4" />
        <rect class="error-page-ill-panel" x="126" y="124" width="72" height="22" rx="8" />
        <circle class="error-page-ill-panel-accent" cx="198" cy="135" r="7" />
        <path class="error-page-ill-thin" d="M140 135h34" />

        {{-- Sight line that misses the mark --}}
        <path class="error-page-ill-accent-dash error-page-anim-march" d="M208 135H380" />
        <text class="error-page-ill-label" x="294" y="124" text-anchor="middle">OFF LEVEL</text>

        {{-- Levelling staff --}}
        <rect class="error-page-ill-panel" x="380" y="80" width="24" height="238" />
        <path class="error-page-ill-fill-accent" d="M380 92h12v12h-12zM380 116h12v12h-12zM380 140h12v12h-12zM380 164h12v12h-12zM380 188h12v12h-12zM380 212h12v12h-12zM380 236h12v12h-12zM380 260h12v12h-12zM380 284h12v12h-12z" />
        <circle class="error-page-ill-accent error-page-anim-blink" cx="392" cy="182" r="14" />

        {{-- Survey peg --}}
        <path class="error-page-ill-accent" d="M290 318v-28M284 290h12" />
        <path class="error-page-ill-fill-accent" d="M290 290l10-6-10-6Z" />
    </svg>
@endsection
