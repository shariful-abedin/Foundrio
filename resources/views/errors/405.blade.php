@extends('errors::page', ['code' => 405])

@section('label', 'Method Not Allowed')

@section('heading')Wrong Entrance, <em>Please Detour.</em>@endsection

@section('message', 'This address does not accept that kind of request. Please return to the previous page and use the links provided.')

@section('sheet', 'Access Route')

@section('illustration')
    <svg viewBox="0 0 480 360" xmlns="http://www.w3.org/2000/svg" focusable="false">
        {{-- Ground and horizon --}}
        <path class="error-page-ill-line" d="M24 318H456" />
        <path class="error-page-ill-guide" d="M300 196H460" />

        {{-- Road into the distance --}}
        <path class="error-page-ill-line" d="M250 318L360 196M456 318L392 196" />
        <path class="error-page-ill-accent-dash error-page-anim-march" d="M354 318L376 196" />

        {{-- Turn arrow painted on the road --}}
        <path class="error-page-ill-accent" d="M394 296c0-26-10-38-32-42M370 244l-8 10 12 6" />

        {{-- Sign post --}}
        <path class="error-page-ill-line" d="M180 140V318" />
        <rect class="error-page-ill-panel" x="170" y="308" width="20" height="10" />

        {{-- No entry sign --}}
        <circle class="error-page-ill-panel" cx="180" cy="96" r="44" />
        <circle class="error-page-ill-panel-accent" cx="180" cy="96" r="38" />
        <rect class="error-page-ill-fill-paper" x="154" y="89" width="52" height="14" rx="2" />

        {{-- Detour board --}}
        <path class="error-page-ill-panel" d="M114 168H236L258 190L236 212H114Z" />
        <text class="error-page-ill-text" x="168" y="196" text-anchor="middle">DETOUR</text>
        <path class="error-page-ill-accent" d="M216 190h20M230 184l6 6-6 6" />

        {{-- Cones --}}
        <path class="error-page-ill-accent" d="M282 318l9-30h6l9 30zM286 304h20" />
        <path class="error-page-ill-accent" d="M80 318l9-30h6l9 30zM84 304h20" />
        <path class="error-page-ill-accent" d="M418 318l7-22h5l7 22zM421 308h13" />
    </svg>
@endsection
