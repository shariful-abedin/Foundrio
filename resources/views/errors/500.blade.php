@extends('errors::page', ['code' => 500, 'retryable' => true])

@section('label', 'Internal Server Error')

@section('heading')Something Went <em>Wrong.</em>@endsection

@section('message', 'Our team is working to resolve the issue. Please try again in a few moments.')

@section('sheet', 'Structural Fault')

@section('illustration')
    <svg viewBox="0 0 480 360" xmlns="http://www.w3.org/2000/svg" focusable="false">
        {{-- Ground --}}
        <path class="error-page-ill-line" d="M24 318H456" />
        <path class="error-page-ill-thin" d="M48 318l-8 10M88 318l-8 10M128 318l-8 10M168 318l-8 10M208 318l-8 10M248 318l-8 10M288 318l-8 10M328 318l-8 10M368 318l-8 10M408 318l-8 10M448 318l-8 10" />

        {{-- Columns --}}
        <rect class="error-page-ill-panel" x="70" y="140" width="22" height="178" />
        <rect class="error-page-ill-panel" x="388" y="140" width="22" height="178" />
        <path class="error-page-ill-thin" d="M64 140h34M382 140h34M81 160v140M399 160v140" />

        {{-- The cracked beam --}}
        <path class="error-page-ill-panel" d="M92 148L230 158L224 164L231 170L224 178L92 166Z" />
        <path class="error-page-ill-panel" d="M388 148L252 160L258 166L250 172L257 180L388 166Z" />
        <path class="error-page-ill-thin" d="M100 157L218 166M380 157L264 169" />

        {{-- Sparks at the break --}}
        <g class="error-page-anim-flicker">
            <path class="error-page-ill-accent" d="M241 150V132M254 154l10-12M228 154l-10-12M262 168h12M220 168h-12" />
        </g>

        {{-- Falling debris --}}
        <rect class="error-page-ill-fill-accent error-page-anim-fall" x="234" y="204" width="8" height="8" />
        <rect class="error-page-ill-fill-dim error-page-anim-fall" x="248" y="232" width="10" height="6" />
        <rect class="error-page-ill-fill-dim" x="226" y="308" width="16" height="10" />
        <rect class="error-page-ill-fill-dim" x="246" y="312" width="12" height="6" />

        {{-- Temporary shoring prop under the right half --}}
        <path class="error-page-ill-accent" d="M340 318V172M330 172h20M330 318h20" />
        <path class="error-page-ill-thin" d="M336 220h8M336 260h8" />

        {{-- Warning sign --}}
        <path class="error-page-ill-line" d="M150 284V318" />
        <path class="error-page-ill-panel-accent" d="M150 214L186 280H114Z" />
        <path class="error-page-ill-accent error-page-anim-blink" d="M150 236V258M150 268v1" />

        {{-- Hard hat left on site --}}
        <path class="error-page-ill-panel-accent" d="M276 318a22 20 0 0 1 44 0Z" />
        <path class="error-page-ill-line" d="M268 318h60M298 298v-8" />
    </svg>
@endsection
