@extends('layouts.super-admin', ['title' => 'Tasks'])

@section('content')
    <x-super-admin.page-header eyebrow="Operations" title="Tasks" description="Every task across all teams. Open work and the nearest deadlines come first; each task opens in the admin workspace, where it is worked on.">
        <x-slot:actions>
            <x-super-admin.button :href="route('admin.tasks.create')" variant="secondary" icon="plus">Assign a task (admin workspace)</x-super-admin.button>
        </x-slot:actions>
    </x-super-admin.page-header>

    <div class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-super-admin.stat label="All tasks" :value="$summary['total']" icon="tasks" :href="route('super-admin.tasks.index')" />
        <x-super-admin.stat label="Open" :value="$summary['open']" :hint="$summary['in_progress'].' in progress'" icon="clock" tone="info" :href="route('super-admin.tasks.index', ['state' => 'open'])" />
        <x-super-admin.stat label="Overdue" :value="$summary['overdue']" icon="alert" :tone="$summary['overdue'] > 0 ? 'danger' : 'neutral'" :href="route('super-admin.tasks.index', ['state' => 'overdue'])" />
        <x-super-admin.stat label="Done" :value="$summary['done']" icon="check-circle" tone="success" :href="route('super-admin.tasks.index', ['state' => 'done'])" />
    </div>

    <x-super-admin.filters class="mt-6" :action="route('super-admin.tasks.index')" :search="$search" search-placeholder="Search task titles" :active="$search !== '' || $status || $priority || $projectId || $state">
        <x-super-admin.select name="state" label="Progress" compact :options="['open' => 'Open', 'overdue' => 'Overdue', 'done' => 'Done']" :selected="$state" placeholder="Any progress" />
        <x-super-admin.select name="status" label="Status" compact :options="$statuses" :selected="$status?->value" placeholder="Any status" />
        <x-super-admin.select name="priority" label="Priority" compact :options="$priorities" :selected="$priority?->value" placeholder="Any priority" />
        <x-super-admin.select name="project" label="Project" compact :options="$projects" :selected="$projectId" placeholder="Any project" />
    </x-super-admin.filters>

    <x-super-admin.card class="mt-4" :padded="false">
        @if ($tasks->isEmpty())
            <div class="p-6"><x-super-admin.empty title="No tasks found" icon="tasks">Try another search or filter.</x-super-admin.empty></div>
        @else
            <div class="overflow-x-auto">
                <table class="sa-table">
                    <caption class="sr-only">Tasks</caption>
                    <thead>
                        <tr>
                            <th scope="col">Task</th>
                            <th scope="col">Project</th>
                            <th scope="col">Assignees</th>
                            <th scope="col">Priority</th>
                            <th scope="col">Status</th>
                            <th scope="col">Deadline</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tasks as $task)
                            <tr>
                                <td class="max-w-xs">
                                    <a href="{{ route('admin.tasks.show', $task) }}" class="block truncate font-semibold hover:text-accent">{{ $task->title }}</a>
                                    <span class="block text-xs text-ink-3">{{ $task->reference() }} · by {{ $task->creator?->name ?? 'Unknown' }}</span>
                                </td>
                                <td class="text-ink-2">
                                    @if ($task->project)
                                        <a href="{{ route('super-admin.projects.show', $task->project) }}" class="hover:text-accent">{{ $task->project->name }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="max-w-[14rem] truncate text-ink-2">{{ $task->assignees->pluck('name')->join(', ') ?: '—' }}</td>
                                <td><x-super-admin.badge :tone="$task->priority->tone()" :dot="false">{{ $task->priority->label() }}</x-super-admin.badge></td>
                                <td><x-super-admin.badge :tone="$task->status->tone()">{{ $task->status->label() }}</x-super-admin.badge></td>
                                <td @class(['whitespace-nowrap', 'font-semibold text-danger' => $task->isOverdue(), 'text-ink-2' => ! $task->isOverdue()])>{{ $task->deadline?->format('j M Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-super-admin.card>

    <div class="mt-6">{{ $tasks->links('super-admin.partials.pagination') }}</div>
@endsection
