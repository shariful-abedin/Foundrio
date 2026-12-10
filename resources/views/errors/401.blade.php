@extends('errors::page', ['code' => 401])

@section('label', 'Unauthorized')

@section('heading')Site Pass <em>Required.</em>@endsection

@section('message', 'You need to sign in before entering this area. Please check your credentials and try again.')

@section('sheet', 'Gate Access')

@section('illustration')
    <svg viewBox="0 0 480 360" xmlns="http://www.w3.org/2000/svg" focusable="false">
        {{-- Ground --}}
        <path class="error-page-ill-line" d="M24 318H456" />
        <path class="error-page-ill-thin" d="M48 318l-8 10M88 318l-8 10M128 318l-8 10M168 318l-8 10M208 318l-8 10M248 318l-8 10M288 318l-8 10M328 318l-8 10M368 318l-8 10M408 318l-8 10M448 318l-8 10" />

        {{-- Security fence --}}
        <path class="error-page-ill-line" d="M100 176H290M100 296H290" />
        <path class="error-page-ill-thin" d="M110 318V160M130 318V160M150 318V160M170 318V160M190 318V160M210 318V160M230 318V160M250 318V160M270 318V160" />
        <path class="error-page-ill-accent" d="M106 160l4-8 4 8M126 160l4-8 4 8M146 160l4-8 4 8M166 160l4-8 4 8M186 160l4-8 4 8M206 160l4-8 4 8M226 160l4-8 4 8M246 160l4-8 4 8M266 160l4-8 4 8" />

        {{-- Gate pillar and card reader --}}
        <rect class="error-page-ill-panel" x="290" y="110" width="30" height="208" />
        <path class="error-page-ill-thin" d="M286 110h38" />
        <rect class="error-page-ill-panel" x="332" y="164" width="44" height="66" rx="6" />
        <path class="error-page-ill-thin" d="M320 196h12" />
        <rect class="error-page-ill-panel-accent" x="340" y="174" width="28" height="18" rx="2" />
        <circle class="error-page-ill-fill-accent error-page-anim-blink" cx="354" cy="214" r="4" />
        <text class="error-page-ill-label" x="354" y="250" text-anchor="middle">SCAN</text>

        {{-- Turnstile arms --}}
        <circle class="error-page-ill-panel" cx="410" cy="262" r="12" />
        <path class="error-page-ill-line" d="M410 262h40M410 262l-20 34M410 274V318" />

        {{-- Site pass on a lanyard --}}
        <g class="error-page-anim-swing">
            <circle class="error-page-ill-accent" cx="196" cy="40" r="4" />
            <path class="error-page-ill-thin" d="M196 44V96" />
            <rect class="error-page-ill-panel-accent" x="188" y="96" width="16" height="8" rx="2" />
            <rect class="error-page-ill-panel" x="158" y="104" width="76" height="104" rx="8" />
            <rect class="error-page-ill-panel-light" x="176" y="118" width="40" height="40" rx="3" />
            <path class="error-page-ill-fill-accent" d="M182 148a14 13 0 0 1 28 0Z" />
            <path class="error-page-ill-accent" d="M178 148h36M196 135v-4" />
            <path class="error-page-ill-thin" d="M176 172h40M182 184h28" />
            <text class="error-page-ill-label" x="196" y="200" text-anchor="middle">SITE PASS</text>
        </g>
    </svg>
@endsection
