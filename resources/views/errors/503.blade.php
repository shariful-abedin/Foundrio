{{--
    Shown during `php artisan down`, and pre-rendered by
    `php artisan down --render="errors::503"`; it must not rely on $exception.
--}}
@extends('errors::page', ['code' => 503, 'retryable' => true])

@section('label', 'Under Maintenance')

@section('heading')We're Building Something <em>Better.</em>@endsection

@section('message', 'Our website is temporarily under maintenance. We\'ll be back soon.')

@section('note', 'Scheduled upgrades are under way. Thank you for your patience while our team finishes the work.')

@section('sheet', 'Site Upgrade')

@section('illustration')
    <svg viewBox="0 0 480 360" xmlns="http://www.w3.org/2000/svg" focusable="false">
        <defs>
            <clipPath id="error-page-clip-503">
                <rect x="0" y="54" width="480" height="300" />
            </clipPath>
        </defs>

        {{-- Ground --}}
        <path class="error-page-ill-line" d="M24 318H456" />
        <path class="error-page-ill-thin" d="M48 318l-8 10M88 318l-8 10M128 318l-8 10M168 318l-8 10M208 318l-8 10M248 318l-8 10M288 318l-8 10M328 318l-8 10M368 318l-8 10M408 318l-8 10M448 318l-8 10" />

        {{-- Tower crane on the right, jib reaching left --}}
        <path class="error-page-ill-line" d="M400 318V52M420 318V52" />
        <path class="error-page-ill-thin" d="M400 318L420 296L400 274L420 252L400 230L420 208L400 186L420 164L400 142L420 120L400 98L420 76L400 56" />
        <rect class="error-page-ill-panel" x="386" y="306" width="48" height="12" />
        <path class="error-page-ill-line" d="M400 40L410 12L420 40" />
        <path class="error-page-ill-thin" d="M410 12L456 40M410 12L240 40" />
        <path class="error-page-ill-line" d="M456 40H200L194 46L200 52H400M456 40V52H420" />
        <path class="error-page-ill-thin" d="M400 52L384 40L368 52L352 40L336 52L320 40L304 52L288 40L272 52L256 40L240 52L224 40L208 52" />
        <rect class="error-page-ill-panel-accent" x="430" y="52" width="24" height="20" />
        <rect class="error-page-ill-fill-accent" x="292" y="52" width="16" height="6" />

        {{-- A new floor being lowered into place --}}
        <g clip-path="url(#error-page-clip-503)">
            <g class="error-page-anim-lower">
                <path class="error-page-ill-thin" d="M300 58V128" />
                <circle class="error-page-ill-accent" cx="300" cy="132" r="4" />
                <path class="error-page-ill-thin" d="M300 136L280 150M300 136L320 150" />
                <rect class="error-page-ill-panel-accent" x="277" y="150" width="46" height="42" />
            </g>
        </g>

        {{-- Building --}}
        <path class="error-page-ill-line error-page-anim-draw" pathLength="1" d="M230 318V192H370V318M277 318V192M323 318V192M230 276H370M230 234H370" />
        <path class="error-page-ill-guide" d="M230 192V150H277M323 150H370V192" />
        <rect class="error-page-ill-fill-soft error-page-anim-blink-slow" x="240" y="244" width="27" height="22" />
        <rect class="error-page-ill-fill-soft error-page-anim-blink-slow" x="333" y="202" width="27" height="22" />
        <path class="error-page-ill-thin" d="M240 202h27v22h-27zM287 202h26v22h-26zM287 244h26v22h-26zM333 244h27v22h-27zM240 286h27v22h-27zM333 286h27v22h-27zM288 290h24v28" />

        {{-- Maintenance board with gears and a progress bar --}}
        <path class="error-page-ill-line" d="M70 250V318M176 250V318" />
        <rect class="error-page-ill-panel" x="48" y="176" width="150" height="74" rx="3" />
        <text class="error-page-ill-text error-page-ill-text--paper" x="123" y="206" text-anchor="middle">SITE UPGRADE</text>
        <rect class="error-page-ill-fill-dim" x="66" y="218" width="114" height="8" rx="4" />
        <rect class="error-page-ill-fill-accent error-page-anim-progress" x="66" y="218" width="114" height="8" rx="4" />
        <text class="error-page-ill-label" x="123" y="241" text-anchor="middle">IN PROGRESS</text>

        <g class="error-page-anim-spin">
            <path class="error-page-ill-teeth" d="M90 160h7M84.7 172.7l5 5M72 178v7M59.3 172.7l-5 5M54 160h-7M59.3 147.3l-5-5M72 142v-7M84.7 147.3l5-5" />
            <circle class="error-page-ill-panel-accent" cx="72" cy="160" r="18" />
            <circle class="error-page-ill-panel" cx="72" cy="160" r="6" />
        </g>
        <g class="error-page-anim-spin-reverse">
            <path class="error-page-ill-teeth-sm" d="M117 140h5M111.5 149.5l2.5 4.4M100.5 149.5l-2.5 4.4M95 140h-5M100.5 130.5l-2.5-4.4M111.5 130.5l2.5-4.4" />
            <circle class="error-page-ill-panel" cx="106" cy="140" r="11" />
            <circle class="error-page-ill-fill-accent" cx="106" cy="140" r="3" />
        </g>
    </svg>
@endsection
