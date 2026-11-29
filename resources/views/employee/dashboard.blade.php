@use('App\Enums\TaskStatus')

@php
    // Same calculation as User::completionRate(), which administrators see for this employee.
    $completionRate = $summary['total'] === 0 ? 0 : (int) round($summary['done'] / $summary['total'] * 100);
@endphp

@extends('layouts.workspace', ['title' => 'My dashboard'])

@section('content')
    <x-workspace.page-header eyebrow="Employee workspace" :title="'Welcome, '.$user->name" description="Your assigned work, what is due next and the projects you are part of.">
        <x-slot:meta>
            <p class="mt-3 inline-flex items-center gap-2 text-sm text-paper/55 admin:mt-2">
                <x-icon name="calendar" class="size-4 text-brass" />{{ now()->format('l, j F Y') }}
            </p>
        </x-slot:meta>
        <x-slot:actions>
            <x-workspace.action :href="route('employee.tasks.index')" icon="tasks">My tasks</x-workspace.action>
        </x-slot:actions>
    </x-workspace.page-header>

    <section class="mt-10" aria-labelledby="my-tasks-title">
        <h2 id="my-tasks-title" class="text-base font-semibold text-paper">My task figures</h2>
        <ul class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <li><x-workspace.stat label="Assigned tasks" :value="$summary['total']" note="Everything assigned to you" icon="tasks" tone="info" :href="route('employee.tasks.index')" /></li>
            <li><x-workspace.stat label="Completed" :value="$summary['done']" note="Finished work" icon="check-square" tone="success" :href="route('employee.tasks.index', ['status' => 'completed'])" /></li>
            <li><x-workspace.stat label="Pending" :value="$summary['open']" :note="$summary['in_progress'].' in progress'" icon="clock" tone="warning" /></li>
            <li><x-workspace.stat label="Overdue" :value="$summary['overdue']" note="Past the deadline" icon="alert" :href="route('employee.tasks.index', ['overdue' => 1])" :alert="$summary['overdue'] > 0" /></li>
        </ul>
    </section>

    {{-- grid-cols-1: one column below xl that cannot grow wider than the page, so the task table scrolls inside its card. --}}
    <div class="mt-8 grid grid-cols-1 gap-8 xl:grid-cols-12 xl:items-start">
        <section class="xl:col-span-8" aria-labelledby="next-title">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 id="next-title" class="font-display text-xl font-semibold tracking-tight">Up next</h2>
                <a href="{{ route('employee.tasks.index') }}" class="link-arrow text-paper/75 transition-colors hover:text-paper">
                    <span>All my tasks</span>
                    <x-icon name="arrow-right" class="size-4 text-brass" />
                </a>
            </div>
            @if ($upcomingTasks->isEmpty())
                <x-workspace.empty icon="check-square" title="You are all caught up" class="mt-6">New tasks assigned to you will appear here straight away.</x-workspace.empty>
            @else
                <x-workspace.task-table :tasks="$upcomingTasks" route="employee.tasks.show" :show-assignee="false" caption="My open tasks, nearest deadline first" class="mt-6" />
            @endif

            <x-workspace.panel title="My tasks by status" class="mt-8">
                <x-chart.bars
                    caption="Number of my tasks in each status"
                    :items="collect($tasksByStatus)->mapWithKeys(fn ($count, $status) => [TaskStatus::from($status)->label() => $count])->all()"
                />
            </x-workspace.panel>
        </section>

        <div class="grid grid-cols-1 content-start gap-8 xl:col-span-4">
            <x-workspace.panel title="My progress">
                <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                    <p class="font-display text-3xl font-semibold tabular-nums">{{ $completionRate }}%</p>
                    <p class="text-sm text-paper/60">{{ $summary['total'] === 0 ? 'No tasks assigned yet' : $summary['done'].' of '.trans_choice('{1} :count task|[2,*] :count tasks', $summary['total']).' done' }}</p>
                </div>
                <progress class="meter meter-success mt-3" max="100" value="{{ $completionRate }}" aria-label="{{ $completionRate }}% of my tasks done">{{ $completionRate }}%</progress>
                <p class="mt-3 text-sm text-paper/60">{{ $summary['in_progress'] }} in progress · {{ $summary['overdue'] }} overdue</p>
            </x-workspace.panel>

            <x-workspace.panel title="Current projects">
                @if ($currentProjects->isEmpty())
                    <p class="text-sm text-paper/55">You are not on any active project.</p>
                @else
                    <ul class="grid gap-4 text-sm">
                        @foreach ($currentProjects as $project)
                            <li class="grid gap-2">
                                <p class="font-medium break-words">{{ $project->name }}</p>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-paper/55">{{ trans_choice('{0} No open tasks for you|{1} :count open task for you|[2,*] :count open tasks for you', $project->my_open_tasks_count) }}</span>
                                    <x-admin.status-badge :status="$project->status" />
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-workspace.panel>

            <x-workspace.panel title="Latest notifications">
                <x-slot:actions>
                    <a href="{{ route('workspace.notifications.index') }}" class="link-arrow text-paper/70 transition-colors hover:text-paper">
                        <span>All</span>
                        <x-icon name="arrow-right" class="size-4 text-brass" />
                    </a>
                </x-slot:actions>
                @if ($notifications->isEmpty())
                    <p class="text-sm text-paper/55">No notifications yet.</p>
                @else
                    <ul class="grid gap-4 text-sm">
                        @foreach ($notifications as $notification)
                            <li>
                                <a href="{{ route('workspace.notifications.show', $notification->id) }}" class="group block">
                                    <span @class(['flex items-center gap-2 font-medium transition-colors group-hover:text-brass', 'text-paper' => $notification->unread(), 'text-paper/70' => ! $notification->unread()])>
                                        @if ($notification->unread())
                                            <span class="size-1.5 shrink-0 rounded-full bg-brass" aria-hidden="true"></span>
                                            <span class="sr-only">Unread:</span>
                                        @endif
                                        {{ $notification->data['title'] ?? 'Notification' }}
                                    </span>
                                    <span class="mt-1 block text-paper/55">{{ $notification->data['message'] ?? '' }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-workspace.panel>
        </div>
    </div>
@endsection
