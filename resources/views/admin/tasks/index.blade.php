@php
    $isFiltered = $search !== '' || $status !== null || $priority !== null || $projectId !== null || $employeeId !== null || $onlyOverdue;
@endphp

@extends('layouts.workspace', ['title' => 'Tasks'])

@section('content')
    <x-workspace.page-header
        eyebrow="Administration"
        title="Tasks"
        :description="auth()->user()->isSuperAdmin() ? 'Every task in the company. Open work comes first, nearest deadline first.' : 'Tasks you are responsible for. Open work comes first, nearest deadline first.'"
    >
        <x-slot:actions>
            @can('create', \App\Models\Task::class)
                <x-workspace.action :href="route('admin.tasks.create')" icon="plus">Assign task</x-workspace.action>
            @endcan
        </x-slot:actions>
    </x-workspace.page-header>

    <ul class="mt-10 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <li><x-workspace.stat label="All tasks" :value="$summary['total']" icon="tasks" :href="route('admin.tasks.index')" /></li>
        <li><x-workspace.stat label="Pending" :value="$summary['open']" :note="$summary['in_progress'].' in progress'" icon="clock" /></li>
        <li><x-workspace.stat label="Completed" :value="$summary['done']" icon="check-square" :href="route('admin.tasks.index', ['status' => 'completed'])" /></li>
        <li><x-workspace.stat label="Overdue" :value="$summary['overdue']" icon="alert" :href="route('admin.tasks.index', ['overdue' => 1])" :alert="$summary['overdue'] > 0" /></li>
    </ul>

    <form method="GET" action="{{ route('admin.tasks.index') }}" class="mt-8 grid items-end gap-4 rounded-xl border border-paper/10 bg-charcoal p-5 shadow-card sm:p-6 md:grid-cols-3 xl:grid-cols-[minmax(0,1.6fr)_repeat(4,minmax(0,1fr))]" role="search" aria-label="Search and filter tasks">
        <x-form.input tone="dark" name="search" type="search" label="Search" :value="$search" placeholder="Title or task ID" maxlength="100" />
        <x-form.select tone="dark" name="status" label="Status" :options="$statuses" :selected="$status?->value" placeholder="All statuses" />
        <x-form.select tone="dark" name="priority" label="Priority" :options="$priorities" :selected="$priority?->value" placeholder="All priorities" />
        <x-form.select tone="dark" name="project" label="Project" :options="$projects" :selected="$projectId" placeholder="All projects" />
        <x-form.select tone="dark" name="employee" label="Employee" :options="$employees" :selected="$employeeId" placeholder="All employees" />
        <div class="flex flex-wrap items-center gap-6 md:col-span-3 xl:col-span-5">
            <label class="flex cursor-pointer items-center gap-3 text-sm text-paper/80">
                <input type="checkbox" name="overdue" value="1" class="size-4 cursor-pointer accent-brass" @checked($onlyOverdue)>
                Only overdue tasks
            </label>
            <x-form.submit variant="primary" class="sm:w-auto">Apply</x-form.submit>
            @if ($isFiltered)
                <a href="{{ route('admin.tasks.index') }}" class="text-sm whitespace-nowrap text-paper/65 underline-offset-4 transition-colors hover:text-paper hover:underline">Clear filters</a>
            @endif
        </div>
    </form>

    @if ($tasks->isEmpty())
        <x-workspace.empty :icon="$isFiltered ? 'search' : 'tasks'" :title="$isFiltered ? 'No tasks match these filters' : 'No tasks yet'" class="mt-8">
            {{ $isFiltered ? 'Try a different search term, or clear the filters.' : 'Tasks you assign will be listed here.' }}
        </x-workspace.empty>
    @else
        <p class="mt-8 text-sm text-paper/60" role="status">{{ trans_choice('{1} :count task|[2,*] :count tasks', $tasks->total()) }}</p>
        <x-workspace.task-table :tasks="$tasks" route="admin.tasks.show" show-description manage class="mt-4" />
        <div class="mt-8 text-paper">{{ $tasks->links() }}</div>
    @endif
@endsection
