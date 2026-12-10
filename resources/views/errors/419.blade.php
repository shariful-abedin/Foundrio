{{-- "Go back" reloads the previous page, so the form returns with a fresh security token. --}}
@extends('errors::page', ['code' => 419, 'backMode' => 'reload'])

@section('label', 'Page Expired')

@section('heading')Your Site Permit Has <em>Expired.</em>@endsection

@section('message', 'Your session expired for security reasons. Please go back, refresh the page and try again.')

@section('sheet', 'Permit Renewal')

@section('illustration')
    <svg viewBox="0 0 480 360" xmlns="http://www.w3.org/2000/svg" focusable="false">
        {{-- Desk line --}}
        <path class="error-page-ill-guide" d="M24 318H456" />

        {{-- Clipboard and permit --}}
        <rect class="error-page-ill-panel" x="150" y="64" width="180" height="240" rx="8" />
        <rect class="error-page-ill-panel-light" x="166" y="90" width="148" height="198" rx="2" />
        <rect class="error-page-ill-panel" x="206" y="52" width="68" height="24" rx="5" />
        <rect class="error-page-ill-fill-accent" x="222" y="60" width="36" height="8" rx="2" />

        <text class="error-page-ill-text error-page-ill-text--paper" x="240" y="118" text-anchor="middle">SITE PERMIT</text>
        <path class="error-page-ill-accent" d="M190 128h100" />
        <path class="error-page-ill-thin" d="M184 148h112M184 162h92M184 176h104M184 190h76" />
        <text class="error-page-ill-label" x="184" y="226">VALID UNTIL</text>
        <path class="error-page-ill-thin" d="M184 234h66" />
        <text class="error-page-ill-label" x="184" y="258">AUTHORISED BY</text>
        <path class="error-page-ill-accent" d="M184 276c8-12 14 6 22-4s14-6 20 3 10-8 16-2" />

        {{-- Expired stamp --}}
        <g class="error-page-anim-stamp">
            <rect class="error-page-ill-panel-light" x="186" y="200" width="108" height="42" rx="4" />
            <rect class="error-page-ill-accent" x="186" y="200" width="108" height="42" rx="4" />
            <rect class="error-page-ill-accent-dash" x="192" y="206" width="96" height="30" rx="2" />
            <text class="error-page-ill-text" x="240" y="227" text-anchor="middle">EXPIRED</text>
        </g>

        {{-- Pen --}}
        <path class="error-page-ill-panel-accent" d="M350 280L392 178L404 183L362 285Z" />
        <path class="error-page-ill-accent" d="M350 280L348 296L362 285" />
        <path class="error-page-ill-thin" d="M388 188l12 5" />

        {{-- Clock --}}
        <circle class="error-page-ill-panel" cx="96" cy="250" r="34" />
        <path class="error-page-ill-thin" d="M96 222v5M96 273v5M68 250h5M119 250h5" />
        <path class="error-page-ill-accent error-page-anim-hand" d="M96 250V228" />
        <path class="error-page-ill-line" d="M96 250h14" />
        <circle class="error-page-ill-fill-accent" cx="96" cy="250" r="3" />
    </svg>
@endsection
