@extends('layouts.workspace', ['title' => 'My dashboard'])

@section('content')
    <x-workspace.page-header eyebrow="Employee workspace" :title="'Welcome, '.$user->name" description="Your assigned work, what is due next and the projects you are part of.">
        <x-slot:actions>
            <x-workspace.action :href="route('employee.tasks.index')" icon="tasks">My tasks</x-workspace.action>
        </x-slot:actions>
    </x-workspace.page-header>

    <section class="mt-10" aria-labelledby="my-tasks-title">
        <h2 id="my-tasks-title" class="sr-only">My task figures</h2>
        <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <li><x-workspace.stat label="Assigned tasks" :value="$summary['total']" note="Everything assigned to you" icon="tasks" :href="route('employee.tasks.index')" /></li>
            <li><x-workspace.stat label="Completed" :value="$summary['done']" note="Finished work" icon="check-square" :href="route('employee.tasks.index', ['status' => 'completed'])" /></li>
            <li><x-workspace.stat label="Pending" :value="$summary['open']" :note="$summary['in_progress'].' in progress'" icon="clock" /></li>
            <li><x-workspace.stat label="Overdue" :value="$summary['overdue']" note="Past the deadline" icon="alert" :href="route('employee.tasks.index', ['overdue' => 1])" :alert="$summary['overdue'] > 0" /></li>
        </ul>
    </section>

    <div class="mt-8 grid gap-8 xl:grid-cols-12">
        <section class="xl:col-span-8" aria-labelledby="next-title">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 id="next-title" class="font-display text-2xl font-medium tracking-tight">Up next</h2>
                <a href="{{ route('employee.tasks.index') }}" class="link-arrow text-paper/75 transition-colors hover:text-paper">
                    <span>All my tasks</span>
                    <x-icon name="arrow-right" class="size-4 text-brass" />
                </a>
            </div>
            @if ($upcomingTasks->isEmpty())
                <x-workspace.empty title="You are all caught up" class="mt-6">New tasks assigned to you will appear here straight away.</x-workspace.empty>
            @else
                <x-workspace.task-table :tasks="$upcomingTasks" route="employee.tasks.show" :show-assignee="false" caption="My open tasks, nearest deadline first" class="mt-6" />
            @endif
        </section>

        <div class="grid content-start gap-8 xl:col-span-4">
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
