@extends('errors::page', ['code' => 400])

@section('label', 'Bad Request')

@section('heading')These Plans Don't <em>Add Up.</em>@endsection

@section('message', 'The request could not be understood. Please check the address or the information you submitted and try again.')

@section('sheet', 'Revision 01')

@section('illustration')
    <svg viewBox="0 0 480 360" xmlns="http://www.w3.org/2000/svg" focusable="false">
        {{-- Drawing sheet --}}
        <rect class="error-page-ill-panel" x="60" y="50" width="290" height="260" />
        <path class="error-page-ill-guide" d="M40 90H370M40 270H370M100 30V330M320 30V330" />

        {{-- Floor plan --}}
        <path class="error-page-ill-wall error-page-anim-draw" pathLength="1" d="M100 90H320V270H100ZM210 90V170M210 200V270M100 180H170" />
        <path class="error-page-ill-thin" d="M210 170a30 30 0 0 1 30 30M170 180a24 24 0 0 1-24 24" />

        {{-- Walls that do not line up --}}
        <path class="error-page-ill-wall" d="M250 206H286M296 226H320" />

        {{-- Revision cloud and tag --}}
        <path class="error-page-ill-accent error-page-anim-blink-slow" d="M240 215a10 10 0 0 1 12-18a10 10 0 0 1 18-8a10 10 0 0 1 20 0a10 10 0 0 1 18 8a10 10 0 0 1 12 18a10 10 0 0 1-12 18a10 10 0 0 1-18 8a10 10 0 0 1-20 0a10 10 0 0 1-18-8a10 10 0 0 1-12-18Z" />
        <path class="error-page-ill-panel-accent" d="M318 150L334 176H302Z" />
        <text class="error-page-ill-text" x="318" y="172" text-anchor="middle">!</text>

        {{-- Dimension that does not close --}}
        <path class="error-page-ill-thin" d="M100 70H320M100 64v12M320 64v12" />
        <rect class="error-page-ill-panel" x="176" y="62" width="68" height="16" />
        <text class="error-page-ill-label" x="210" y="74" text-anchor="middle">?.?? M</text>

        {{-- Compass --}}
        <circle class="error-page-ill-panel-accent" cx="410" cy="88" r="6" />
        <path class="error-page-ill-line" d="M406 94L386 176M414 94L438 172" />
        <path class="error-page-ill-accent" d="M386 176l-2 8M410 82V68" />

        {{-- Set square --}}
        <path class="error-page-ill-panel" d="M372 310H452L372 210Z" />
        <path class="error-page-ill-thin" d="M384 298H422L384 250Z" />
        <path class="error-page-ill-accent" d="M372 290h8M372 270h8M372 250h8M372 230h8" />
    </svg>
@endsection
