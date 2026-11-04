@extends('layouts.workspace', ['title' => 'Edit task '.$task->reference()])

@section('content')
    <a href="{{ route('admin.tasks.show', $task) }}" class="inline-flex min-h-11 items-center gap-3 text-sm text-paper/65 transition-colors hover:text-paper">
        <x-icon name="arrow-left" class="size-4 text-brass" />
        Back to the task
    </a>

    <x-workspace.page-header class="mt-6" :eyebrow="'Task '.$task->reference()" :title="'Edit '.$task->title" description="Change the status from the task page. Employees you add are notified." />

    <form method="POST" action="{{ route('admin.tasks.update', $task) }}" class="mt-10 grid max-w-4xl gap-8" data-submit-state>
        @csrf
        @method('PUT')

        @include('admin.tasks.partials.form')

        <div class="flex flex-wrap items-center gap-6">
            <x-form.submit variant="primary" busy-label="Saving…" class="sm:w-auto">Save changes</x-form.submit>
            <a href="{{ route('admin.tasks.show', $task) }}" class="text-sm text-paper/65 underline-offset-4 hover:text-paper hover:underline">Cancel</a>
        </div>
    </form>
@endsection
