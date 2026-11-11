@php
    $isFiltered = $search !== '' || $status !== null || $priority !== null || $projectId !== null || $onlyOverdue;
@endphp

@extends('layouts.workspace', ['title' => 'My tasks'])

@section('content')
    <x-workspace.page-header eyebrow="Employee workspace" title="My tasks" description="Everything assigned to you, including finished work. Open tasks come first, nearest deadline first." />

    <form method="GET" action="{{ route('employee.tasks.index') }}" class="mt-10 grid items-end gap-4 rounded-xl border border-paper/10 bg-charcoal p-5 shadow-card sm:p-6 md:grid-cols-2 xl:grid-cols-[minmax(0,1.6fr)_repeat(3,minmax(0,1fr))]" role="search" aria-label="Search and filter my tasks">
        <x-form.input tone="dark" name="search" type="search" label="Search" :value="$search" placeholder="Task title" maxlength="100" />
        <x-form.select tone="dark" name="status" label="Status" :options="$statuses" :selected="$status?->value" placeholder="All statuses" />
        <x-form.select tone="dark" name="priority" label="Priority" :options="$priorities" :selected="$priority?->value" placeholder="All priorities" />
        <x-form.select tone="dark" name="project" label="Project" :options="$projects" :selected="$projectId" placeholder="All projects" />
        <div class="flex flex-wrap items-center gap-6 md:col-span-2 xl:col-span-4">
            <label class="flex cursor-pointer items-center gap-3 text-sm text-paper/80">
                <input type="checkbox" name="overdue" value="1" class="size-4 cursor-pointer accent-brass" @checked($onlyOverdue)>
                Only overdue tasks
            </label>
            <x-form.submit variant="primary" class="sm:w-auto">Apply</x-form.submit>
            @if ($isFiltered)
                <a href="{{ route('employee.tasks.index') }}" class="text-sm whitespace-nowrap text-paper/65 underline-offset-4 transition-colors hover:text-paper hover:underline">Clear filters</a>
            @endif
        </div>
    </form>

    @if ($tasks->isEmpty())
        <x-workspace.empty :icon="$isFiltered ? 'search' : 'tasks'" :title="$isFiltered ? 'No tasks match these filters' : 'No tasks assigned to you yet'" class="mt-8">
            {{ $isFiltered ? 'Try a different search term, or clear the filters.' : 'When an administrator assigns you a task, it appears here straight away.' }}
        </x-workspace.empty>
    @else
        <p class="mt-8 text-sm text-paper/60" role="status">{{ trans_choice('{1} :count task|[2,*] :count tasks', $tasks->total()) }}</p>
        <x-workspace.task-table :tasks="$tasks" route="employee.tasks.show" :show-assignee="false" show-description :assigner-names="$assignerNames" caption="My tasks" class="mt-4" />
        <div class="mt-8 text-paper">{{ $tasks->links() }}</div>
    @endif
@endsection
