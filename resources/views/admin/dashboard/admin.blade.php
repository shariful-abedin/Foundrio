@use('App\Enums\TaskStatus')

@extends('layouts.workspace', ['title' => 'Dashboard'])

@section('content')
    <x-workspace.page-header eyebrow="Administration" :title="'Welcome, '.$user->name" description="Your employees, projects and the tasks you are responsible for.">
        <x-slot:meta>
            <p class="mt-3 inline-flex items-center gap-2 text-sm text-paper/55 admin:mt-2">
                <x-icon name="calendar" class="size-4 text-brass" />{{ now()->format('l, j F Y') }}
            </p>
        </x-slot:meta>
        <x-slot:actions>
            @can('createEmployee', \App\Models\User::class)
                <x-workspace.action :href="route('admin.employees.create')" icon="plus" variant="outline">Add employee</x-workspace.action>
            @endcan
            @can('create', \App\Models\Project::class)
                <x-workspace.action :href="route('admin.projects.create')" icon="plus" variant="outline">New project</x-workspace.action>
            @endcan
            @can('create', \App\Models\Task::class)
                <x-workspace.action :href="route('admin.tasks.create')" icon="plus">Assign task</x-workspace.action>
            @endcan
        </x-slot:actions>
    </x-workspace.page-header>

    @include('admin.dashboard.partials.attention')

    <section class="mt-10" aria-labelledby="my-figures-title">
        <h2 id="my-figures-title" class="text-base font-semibold text-paper">Your figures</h2>
        <ul class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <li><x-workspace.stat label="My employees" :value="$employeeCount" note="Employees you manage" icon="users" tone="info" :href="route('admin.employees.index')" /></li>
            <li><x-workspace.stat label="Active projects" :value="$projectSummary['ongoing']" :note="$projectSummary['pending'].' pending start'" icon="folder" :href="route('admin.projects.index')" /></li>
            <li><x-workspace.stat label="Completed projects" :value="$projectSummary['completed']" :note="$projectSummary['total'].' projects in total'" icon="quality" tone="success" :href="route('admin.projects.index', ['status' => 'completed'])" /></li>
            <li><x-workspace.stat label="Pending tasks" :value="$taskSummary['open']" :note="$taskSummary['in_progress'].' in progress'" icon="tasks" tone="warning" :href="route('admin.tasks.index')" /></li>
            <li><x-workspace.stat label="Completed tasks" :value="$taskSummary['done']" :note="$taskSummary['total'].' tasks in total'" icon="check-square" tone="success" :href="route('admin.tasks.index', ['status' => TaskStatus::Completed->value])" /></li>
            <li><x-workspace.stat label="Overdue tasks" :value="$taskSummary['overdue']" note="Open past their deadline" icon="alert" :href="route('admin.tasks.index', ['overdue' => 1])" :alert="$taskSummary['overdue'] > 0" /></li>
        </ul>
    </section>

    <div class="mt-8 grid grid-cols-1 gap-8 xl:grid-cols-12 xl:items-start">
        <x-workspace.panel title="Tasks by status" class="xl:col-span-5">
            <x-chart.bars
                caption="Number of your tasks in each status"
                :items="collect($tasksByStatus)->mapWithKeys(fn ($count, $status) => [TaskStatus::from($status)->label() => $count])->all()"
            />
        </x-workspace.panel>

        <x-workspace.panel title="Team progress" class="xl:col-span-7">
            @can('view-reports')
                <x-slot:actions>
                    <a href="{{ route('admin.reports.index') }}" class="link-arrow text-paper/70 transition-colors hover:text-paper">
                        <span>Reports</span>
                        <x-icon name="arrow-right" class="size-4 text-brass" />
                    </a>
                </x-slot:actions>
            @endcan

            @if ($team->isEmpty())
                <p class="text-sm text-paper/60">You do not manage any employees yet.@can('createEmployee', \App\Models\User::class) <a href="{{ route('admin.employees.create') }}" class="text-brass underline-offset-4 hover:underline">Add an employee</a>.@endcan</p>
            @else
                <ul class="grid gap-5">
                    @foreach ($team as $member)
                        <li class="grid gap-2 text-sm">
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <a href="{{ route('admin.employees.show', $member) }}" class="font-medium text-paper transition-colors hover:text-brass">{{ $member->name }}</a>
                                <span class="text-paper/60 tabular-nums">
                                    {{ $member->done_tasks_count }}/{{ $member->assigned_tasks_count }} done
                                    @if ($member->overdue_tasks_count > 0)
                                        · <span class="text-red-300">{{ $member->overdue_tasks_count }} overdue</span>
                                    @endif
                                </span>
                            </div>
                            <progress class="meter meter-success" max="100" value="{{ $member->completionRate() ?? 0 }}" aria-label="{{ $member->name }}: {{ $member->completionRate() ?? 0 }}% of tasks done">{{ $member->completionRate() ?? 0 }}%</progress>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-workspace.panel>
    </div>

    <section class="mt-14" aria-labelledby="deadlines-title">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="deadlines-title" class="font-display text-xl font-semibold tracking-tight">Upcoming deadlines</h2>
            <a href="{{ route('admin.tasks.index') }}" class="link-arrow text-paper/75 transition-colors hover:text-paper">
                <span>All tasks</span>
                <x-icon name="arrow-right" class="size-4 text-brass" />
            </a>
        </div>
        @if ($upcomingTasks->isEmpty())
            <x-workspace.empty icon="tasks" title="No open tasks" class="mt-6">Tasks you assign will appear here, nearest deadline first.</x-workspace.empty>
        @else
            <x-workspace.task-table :tasks="$upcomingTasks" route="admin.tasks.show" caption="Open tasks, nearest deadline first" class="mt-6" />
        @endif
    </section>

    @include('admin.dashboard.partials.inquiries')
@endsection
