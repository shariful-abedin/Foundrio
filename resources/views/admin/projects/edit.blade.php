@extends('layouts.workspace', ['title' => 'Edit '.$project->name])

@section('content')
    <a href="{{ route('admin.projects.show', $project) }}" class="inline-flex min-h-11 items-center gap-3 text-sm text-paper/65 transition-colors hover:text-paper">
        <x-icon name="arrow-left" class="size-4 text-brass" />
        Back to {{ $project->name }}
    </a>

    <x-workspace.page-header class="mt-6" :eyebrow="'Project '.$project->reference()" :title="'Edit '.$project->name" />

    <form method="POST" action="{{ route('admin.projects.update', $project) }}" class="mt-10 grid max-w-4xl gap-8" data-submit-state>
        @csrf
        @method('PUT')

        @include('admin.projects.partials.form')

        <div class="flex flex-wrap items-center gap-6">
            <x-form.submit variant="primary" busy-label="Saving…" class="sm:w-auto">Save changes</x-form.submit>
            <a href="{{ route('admin.projects.show', $project) }}" class="text-sm text-paper/65 underline-offset-4 hover:text-paper hover:underline">Cancel</a>
        </div>
    </form>
@endsection
