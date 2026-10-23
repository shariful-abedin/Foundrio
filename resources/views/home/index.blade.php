@extends('layouts.site', [
    'title' => $page['meta']['title'],
    'description' => $page['meta']['description'],
])

@section('content')
    @include('home.sections.hero', ['hero' => $page['hero']])
    @include('home.sections.intro', ['intro' => $page['intro']])
    @include('home.sections.stats', ['stats' => $page['stats']])
    @include('home.sections.services', ['services' => $page['services']])
    @include('home.sections.projects', ['projects' => $page['projects']])
    @include('home.sections.expertise', ['expertise' => $page['expertise']])
    @include('home.sections.process', ['process' => $page['process']])
    @include('home.sections.statement', ['statement' => $page['statement']])
    @include('home.sections.strengths', ['strengths' => $page['strengths']])
    @include('home.sections.careers', ['careers' => $page['careers']])
    @include('home.sections.cta', ['cta' => $page['cta']])
@endsection
