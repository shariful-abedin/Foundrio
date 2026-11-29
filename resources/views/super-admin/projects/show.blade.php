@extends('layouts.super-admin', ['title' => $project->name])
@use('App\Enums\ProjectStatus')
@use('Illuminate\Support\Number')

@php
    $money = fn ($amount): string => $amount === null ? '—' : 'BDT '.Number::format((float) $amount, 0);
    $isCompleted = $project->status === ProjectStatus::Completed;
@endphp

@section('content')
    <a href="{{ route('super-admin.projects.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-3 transition hover:text-ink">
        <x-icon name="arrow-left" class="size-4" />Projects
    </a>

    <x-super-admin.page-header class="mt-4" :eyebrow="'Project '.$project->reference()" :title="$project->name" :description="$project->summary">
        <x-slot:meta>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-super-admin.badge :tone="$project->status->tone()">{{ $project->status->label() }}</x-super-admin.badge>
                @if ($project->isApproved())
                    <x-super-admin.badge tone="success">Approved by {{ $project->approver?->name ?? 'a Super Admin' }} · {{ $project->approved_at->format('j M Y') }}</x-super-admin.badge>
                @elseif (! $isCompleted)
                    <x-super-admin.badge tone="warning">Awaiting approval</x-super-admin.badge>
                @endif
                <span class="text-sm text-ink-3">{{ $project->client ?? 'No client' }} · {{ $project->location }}</span>
            </div>
        </x-slot:meta>
        <x-slot:actions>
            <x-super-admin.button :href="route('admin.projects.show', $project)" variant="secondary" icon="external">Open in admin workspace</x-super-admin.button>
            @unless ($project->isApproved() || $isCompleted)
                <form method="POST" action="{{ route('super-admin.projects.approve', $project) }}" data-submit-state>
                    @csrf
                    <x-super-admin.button type="submit" icon="check-circle" busy-label="Approving…">Approve project</x-super-admin.button>
                </form>
            @endunless
        </x-slot:actions>
    </x-super-admin.page-header>

    <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-super-admin.stat label="Progress" :value="$project->progress().'%'" :hint="$project->done_tasks_count.' of '.$project->tasks_count.' tasks done'" icon="chart" tone="info" />
        <x-super-admin.stat label="Budget" :value="$money($finances['budget'])" :hint="$finances['utilization'] === null ? 'No budget set' : $finances['utilization'].'% used'" icon="wallet" :tone="$finances['utilization'] !== null && $finances['utilization'] > 100 ? 'danger' : 'accent'" />
        <x-super-admin.stat label="Payments received" :value="$money($finances['revenue'])" icon="trending-up" tone="success" />
        <x-super-admin.stat label="Spent" :value="$money($finances['expenses'])" icon="trending-down" :tone="$finances['utilization'] !== null && $finances['utilization'] > 100 ? 'danger' : 'neutral'" />
    </div>

    <div class="mt-4 grid grid-cols-1 gap-3 xl:grid-cols-12">
        <div class="grid min-w-0 content-start gap-4 xl:col-span-8">
            <x-super-admin.card title="Overview" icon="folder">
                <div class="grid gap-4 lg:grid-cols-2">
                    <div>
                        <div class="flex items-center justify-between text-sm"><span class="text-ink-3">Task progress</span><span class="font-semibold tabular-nums">{{ $project->progress() }}%</span></div>
                        <x-super-admin.meter class="mt-2" :value="$project->progress()" :label="'Task progress'" />
                        @if ($finances['utilization'] !== null)
                            <div class="mt-5 flex items-center justify-between text-sm"><span class="text-ink-3">Budget used</span><span class="font-semibold tabular-nums">{{ $finances['utilization'] }}%</span></div>
                            <x-super-admin.meter class="mt-2" :value="$finances['utilization']" :label="'Budget used'" tone="auto" />
                        @endif
                        <dl class="mt-5 grid grid-cols-3 gap-2 text-center">
                            @foreach (['Open' => $taskCounts['open'], 'Overdue' => $taskCounts['overdue'], 'Done' => $taskCounts['done']] as $label => $count)
                                <div class="rounded-xl bg-white/55 p-2.5 ring-1 ring-white/70"><dt class="text-xs text-ink-3">{{ $label }}</dt><dd @class(['mt-0.5 font-display text-lg font-semibold tabular-nums', 'text-danger' => $label === 'Overdue' && $count > 0])>{{ $count }}</dd></div>
                            @endforeach
                        </dl>
                    </div>
                    <dl class="grid content-start gap-3 text-sm">
                        @foreach ([
                            'Administrator' => $project->manager?->name ?? 'Unassigned',
                            'Category' => $project->category->label(),
                            'Start date' => $project->start_date?->format('j M Y'),
                            'Due date' => $project->due_date?->format('j M Y'),
                            'Completed' => $project->completion_date?->format('j M Y'),
                            'Created by' => $project->creator?->name,
                        ] as $label => $value)
                            <div class="flex justify-between gap-4 border-b border-line pb-2.5 last:border-0"><dt class="text-ink-3">{{ $label }}</dt><dd class="text-right font-medium">{{ $value ?? '—' }}</dd></div>
                        @endforeach
                    </dl>
                </div>
            </x-super-admin.card>

            <x-super-admin.card title="Tasks" description="Open work first. Tasks open in the admin workspace." icon="tasks" :padded="false">
                @if ($tasks->isEmpty())
                    <div class="p-4"><x-super-admin.empty title="No tasks in this project" icon="tasks" /></div>
                @else
                    <div class="overflow-x-auto">
                        <table class="sa-table">
                            <caption class="sr-only">Tasks in {{ $project->name }}</caption>
                            <thead><tr><th scope="col">Task</th><th scope="col">Assignees</th><th scope="col">Status</th><th scope="col">Deadline</th></tr></thead>
                            <tbody>
                                @foreach ($tasks as $task)
                                    <tr>
                                        <td><a href="{{ route('admin.tasks.show', $task) }}" class="font-semibold hover:text-accent">{{ $task->title }}</a><span class="block text-xs text-ink-3">{{ $task->reference() }}</span></td>
                                        <td class="text-ink-2">{{ $task->assignees->pluck('name')->join(', ') ?: '—' }}</td>
                                        <td><x-super-admin.badge :tone="$task->status->tone()">{{ $task->status->label() }}</x-super-admin.badge></td>
                                        <td @class(['whitespace-nowrap', 'font-semibold text-danger' => $task->isOverdue(), 'text-ink-2' => ! $task->isOverdue()])>{{ $task->deadline?->format('j M Y') ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-super-admin.card>

            <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                <x-super-admin.card title="Team" icon="users">
                    @if ($project->members->isEmpty())
                        <p class="text-sm text-ink-3">No team members yet.</p>
                    @else
                        <ul class="grid gap-2.5">
                            @foreach ($project->members as $member)
                                <li class="flex items-center gap-3">
                                    <x-super-admin.avatar :user="$member" size="sm" />
                                    <a href="{{ route('super-admin.employees.show', $member) }}" class="min-w-0 text-sm"><span class="block truncate font-semibold hover:text-accent">{{ $member->name }}</span><span class="block truncate text-xs text-ink-3">{{ $member->employeeProfile?->designation }}</span></a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-super-admin.card>

                <x-super-admin.card title="Oversight history" icon="clock">
                    @if ($oversight->isEmpty())
                        <p class="text-sm text-ink-3">No decisions recorded yet.</p>
                    @else
                        <ol class="grid gap-3">
                            @foreach ($oversight as $entry)
                                <li class="text-sm">
                                    <a href="{{ route('super-admin.activity.show', $entry) }}" class="font-medium hover:text-accent">{{ $entry->description }}</a>
                                    @if (! empty($entry->properties['reason']))
                                        <span class="mt-0.5 block text-xs text-ink-2">“{{ $entry->properties['reason'] }}”</span>
                                    @endif
                                    <span class="block text-xs text-ink-3">{{ $entry->user?->name ?? 'Unknown' }} · {{ $entry->created_at->diffForHumans() }}</span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </x-super-admin.card>
            </div>

            <x-super-admin.card title="Progress notes" icon="edit">
                @if ($project->updates->isEmpty())
                    <p class="text-sm text-ink-3">No progress notes yet.</p>
                @else
                    <ol class="grid gap-4">
                        @foreach ($project->updates as $update)
                            <li class="rounded-2xl bg-white/50 p-4 ring-1 ring-line">
                                <p class="text-sm leading-relaxed whitespace-pre-line text-ink">{{ $update->body }}</p>
                                <p class="mt-2 text-xs text-ink-3">{{ $update->author?->name }} · {{ $update->created_at->format('j M Y, H:i') }}</p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-super-admin.card>
        </div>

        <aside class="grid min-w-0 content-start gap-4 xl:col-span-4" aria-label="Project oversight">
            <x-super-admin.card title="Reassign" description="Put another administrator in charge." icon="swap">
                <form method="POST" action="{{ route('super-admin.projects.reassign', $project) }}" class="grid gap-4" data-submit-state>
                    @csrf
                    @method('PUT')
                    <x-super-admin.select name="manager_id" id="reassign-manager" label="Administrator" :options="$managers" :selected="$project->manager_id" placeholder="No administrator" />
                    <x-super-admin.textarea name="reason" id="reassign-reason" label="Reason" required minlength="5" maxlength="500" class="min-h-20" />
                    <x-super-admin.button type="submit" variant="secondary" icon="swap" busy-label="Reassigning…">Reassign project</x-super-admin.button>
                </form>
            </x-super-admin.card>

            <x-super-admin.card title="Override decisions" description="Change the status, deadline or budget, whatever the administrator decided." icon="flag">
                <form method="POST" action="{{ route('super-admin.projects.override', $project) }}" class="grid gap-4" data-submit-state>
                    @csrf
                    @method('PUT')
                    <x-super-admin.select name="status" id="override-status" label="Status" :options="$statuses" :selected="$project->status->value" required />
                    <x-super-admin.field name="due_date" id="override-due" type="date" label="Due date" :value="$project->due_date?->toDateString()" />
                    <x-super-admin.field name="budget" id="override-budget" type="number" label="Budget (BDT)" :value="$project->budget" min="0" step="0.01" inputmode="decimal" />
                    <x-super-admin.textarea name="reason" id="override-reason" label="Reason" required minlength="5" maxlength="500" class="min-h-20" />
                    <x-super-admin.button type="submit" variant="secondary" icon="flag" busy-label="Saving…">Save override</x-super-admin.button>
                </form>
            </x-super-admin.card>

            <x-super-admin.card title="Finance" icon="wallet">
                <div class="grid gap-2">
                    <x-super-admin.button :href="route('super-admin.finance.transactions.index', ['project' => $project->id])" variant="secondary" icon="eye">View ledger entries</x-super-admin.button>
                    <x-super-admin.button :href="route('super-admin.finance.transactions.create', ['project' => $project->id, 'type' => 'expense'])" variant="ghost" icon="plus">Record an expense</x-super-admin.button>
                    <x-super-admin.button :href="route('super-admin.finance.transactions.create', ['project' => $project->id, 'type' => 'revenue'])" variant="ghost" icon="plus">Record a payment</x-super-admin.button>
                </div>
            </x-super-admin.card>

            @unless ($isCompleted)
                <section class="rounded-2xl border border-danger/20 bg-danger-soft/40 p-5 backdrop-blur-xl sm:p-6" aria-labelledby="close-title">
                    <h2 id="close-title" class="flex items-center gap-2 font-display text-base font-semibold text-[#8a1a12]"><x-super-admin.icon name="x-circle" class="size-4.5" />Close project</h2>
                    <p class="mt-2 text-sm leading-relaxed text-ink-2">Marks the project completed and posts your reason on its timeline for the team.</p>
                    <form method="POST" action="{{ route('super-admin.projects.close', $project) }}" class="mt-4 grid gap-4" data-submit-state>
                        @csrf
                        <x-super-admin.textarea name="reason" id="close-reason" label="Reason for closing" required minlength="5" maxlength="500" class="min-h-20" />
                        <x-super-admin.checkbox name="confirm_closure" label="I want to close this project." required />
                        <x-super-admin.button type="submit" variant="danger" icon="x-circle" busy-label="Closing…">Close project</x-super-admin.button>
                    </form>
                </section>
            @endunless
        </aside>
    </div>
@endsection
