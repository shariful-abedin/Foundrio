{{-- Fallback for any server error (5xx) without its own page. --}}
@php
    $fallbackCode = isset($exception) && method_exists($exception, 'getStatusCode') ? (int) $exception->getStatusCode() : 500;
    $fallbackCode = $fallbackCode >= 500 && $fallbackCode < 600 ? $fallbackCode : 500;
@endphp

@extends('errors::page', ['code' => $fallbackCode, 'retryable' => true])

@section('label', \Symfony\Component\HttpFoundation\Response::$statusTexts[$fallbackCode] ?? 'Server Error')

@section('heading')Work Is <em>Under Way.</em>@endsection

@section('message', 'Our server ran into a problem completing this request. Our team is working on it, so please try again shortly.')

@section('sheet', 'Site Works')

@section('illustration')
    <svg viewBox="0 0 480 360" xmlns="http://www.w3.org/2000/svg" focusable="false">
        {{-- Ground --}}
        <path class="error-page-ill-line" d="M24 318H456" />
        <path class="error-page-ill-thin" d="M48 318l-8 10M88 318l-8 10M128 318l-8 10M168 318l-8 10M208 318l-8 10M248 318l-8 10M288 318l-8 10M328 318l-8 10M368 318l-8 10M408 318l-8 10M448 318l-8 10" />

        {{-- Men at work sign --}}
        <path class="error-page-ill-line" d="M200 200V318" />
        <path class="error-page-ill-panel" d="M200 52L276 128L200 204L124 128Z" />
        <path class="error-page-ill-panel-accent" d="M200 64L264 128L200 192L136 128Z" />
        <circle class="error-page-ill-fill-accent" cx="186" cy="104" r="7" />
        <path class="error-page-ill-accent" d="M190 113L200 142M200 142L190 162M200 142L214 160M194 123L218 136M206 117L230 157" />
        <path class="error-page-ill-fill-accent" d="M226 152l10 8-6 6-8-8Z" />
        <path class="error-page-ill-fill-accent" d="M214 170q14-18 30 0Z" />

        {{-- Barrier with lamp --}}
        <path class="error-page-ill-line" d="M302 248L292 318M314 248L324 318M410 248L400 318M422 248L432 318" />
        <rect class="error-page-ill-panel" x="290" y="236" width="144" height="18" />
        <path class="error-page-ill-fill-accent" d="M298 236h16v18h-16zM330 236h16v18h-16zM362 236h16v18h-16zM394 236h16v18h-16zM426 236h8v18h-8z" />
        <path class="error-page-ill-line" d="M362 236v-8" />
        <circle class="error-page-ill-fill-accent error-page-anim-blink" cx="362" cy="220" r="7" />

        {{-- Cones --}}
        <path class="error-page-ill-accent" d="M92 318l9-30h6l9 30zM96 304h20" />
        <path class="error-page-ill-accent" d="M252 318l7-22h5l7 22zM255 308h13" />
    </svg>
@endsection
