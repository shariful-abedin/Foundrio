@extends('layouts.workspace', ['title' => 'New project'])

@section('content')
    <a href="{{ route('admin.projects.index') }}" class="inline-flex min-h-11 items-center gap-3 text-sm text-paper/65 transition-colors hover:text-paper">
        <x-icon name="arrow-left" class="size-4 text-brass" />
        All projects
    </a>

    <x-workspace.page-header class="mt-6" eyebrow="Projects" title="New project" description="Projects stay internal; they are not published to the website portfolio." />

    <form method="POST" action="{{ route('admin.projects.store') }}" class="mt-10 grid max-w-4xl gap-8" data-submit-state>
        @csrf

        @include('admin.projects.partials.form', ['project' => null])

        <div class="flex flex-wrap items-center gap-6">
            <x-form.submit variant="primary" busy-label="Creating…" class="sm:w-auto">Create project</x-form.submit>
            <a href="{{ route('admin.projects.index') }}" class="text-sm text-paper/65 underline-offset-4 hover:text-paper hover:underline">Cancel</a>
        </div>
    </form>
@endsection
