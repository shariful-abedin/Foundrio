@extends('layouts.workspace', ['title' => 'Assign a task'])

@section('content')
    <a href="{{ route('admin.tasks.index') }}" class="inline-flex min-h-11 items-center gap-3 text-sm text-paper/65 transition-colors hover:text-paper">
        <x-icon name="arrow-left" class="size-4 text-brass" />
        All tasks
    </a>

    <x-workspace.page-header class="mt-6" eyebrow="Tasks" title="Assign a task" description="Each employee you assign sees the task on their dashboard straight away and is notified." />

    @if ($employees->isEmpty())
        <x-workspace.empty icon="users" title="No employees to assign to" class="mt-10">
            You need at least one active employee first.
            @can('createEmployee', \App\Models\User::class)
                <a href="{{ route('admin.employees.create') }}" class="text-brass underline-offset-4 hover:underline">Add an employee</a>
            @endcan
        </x-workspace.empty>
    @else
        <form method="POST" action="{{ route('admin.tasks.store') }}" class="mt-10 grid max-w-4xl gap-8" data-submit-state>
            @csrf

            @include('admin.tasks.partials.form', ['task' => null])

            <div class="flex flex-wrap items-center gap-6">
                <x-form.submit variant="primary" busy-label="Assigning…" class="sm:w-auto">Assign task</x-form.submit>
                <a href="{{ route('admin.tasks.index') }}" class="text-sm text-paper/65 underline-offset-4 hover:text-paper hover:underline">Cancel</a>
            </div>
        </form>
    @endif
@endsection
