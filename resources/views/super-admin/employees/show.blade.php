@extends('layouts.super-admin', ['title' => $employee->name])

@php $profile = $employee->employeeProfile; @endphp

@section('content')
    <a href="{{ route('super-admin.employees.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-3 transition hover:text-ink">
        <x-icon name="arrow-left" class="size-4" />Employees
    </a>

    <div class="glass mt-4 flex flex-col gap-5 rounded-2xl p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
        <div class="flex min-w-0 items-center gap-4">
            <x-super-admin.avatar :user="$employee" size="lg" />
            <div class="min-w-0">
                <p class="text-xs font-semibold tracking-[0.12em] text-accent uppercase">{{ $profile?->employee_code ?? 'Employee' }} · {{ $profile?->designation ?? 'No profile yet' }}</p>
                <h1 class="mt-1 truncate font-display text-2xl font-semibold tracking-tight">{{ $employee->name }}</h1>
                <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-ink-3">
                    <span class="truncate">{{ $employee->email }}</span>
                    <x-super-admin.account-state :user="$employee" />
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-super-admin.button :href="route('super-admin.employees.edit', $employee)" variant="secondary" icon="edit">Edit details</x-super-admin.button>
            <form method="POST" action="{{ route('super-admin.employees.status', $employee) }}" data-submit-state>
                @csrf
                @method('PATCH')
                <input type="hidden" name="is_active" value="{{ $employee->is_active ? 0 : 1 }}">
                @if ($employee->is_active)
                    <x-super-admin.button type="submit" variant="secondary" icon="x-circle" busy-label="Deactivating…">Deactivate</x-super-admin.button>
                @else
                    <x-super-admin.button type="submit" icon="check-circle" busy-label="Activating…">Activate</x-super-admin.button>
                @endif
            </form>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-super-admin.stat label="Open tasks" :value="$employee->open_tasks_count" :hint="$employee->assigned_tasks_count.' assigned in total'" icon="tasks" tone="info" />
        <x-super-admin.stat label="Overdue" :value="$employee->overdue_tasks_count" icon="alert" :tone="$employee->overdue_tasks_count > 0 ? 'danger' : 'neutral'" />
        <x-super-admin.stat label="Completion rate" :value="$employee->completionRate() === null ? '—' : $employee->completionRate().'%'" :hint="$employee->done_tasks_count.' tasks done'" icon="check-circle" tone="success" />
        <x-super-admin.stat label="On time" :value="$employee->onTimeRate() === null ? '—' : $employee->onTimeRate().'%'" hint="Done tasks finished by their deadline" icon="clock" />
    </div>

    <div class="mt-4 grid grid-cols-1 gap-3 xl:grid-cols-12">
        <div class="grid min-w-0 content-start gap-4 xl:col-span-8">
            <x-super-admin.card title="Current work" description="Open tasks first, nearest deadline first. Tasks open in the admin workspace." icon="tasks" :padded="false">
                @if ($tasks->isEmpty())
                    <div class="p-4"><x-super-admin.empty title="No tasks assigned" icon="tasks" /></div>
                @else
                    <div class="overflow-x-auto">
                        <table class="sa-table">
                            <caption class="sr-only">Tasks assigned to {{ $employee->name }}</caption>
                            <thead><tr><th scope="col">Task</th><th scope="col">Project</th><th scope="col">Status</th><th scope="col">Deadline</th></tr></thead>
                            <tbody>
                                @foreach ($tasks as $task)
                                    <tr>
                                        <td><a href="{{ route('admin.tasks.show', $task) }}" class="font-semibold hover:text-accent">{{ $task->title }}</a><span class="block text-xs text-ink-3">{{ $task->reference() }} · {{ $task->priority->label() }}</span></td>
                                        <td class="text-ink-2">{{ $task->project?->name ?? '—' }}</td>
                                        <td><x-super-admin.badge :tone="$task->status->tone()">{{ $task->status->label() }}</x-super-admin.badge></td>
                                        <td @class(['whitespace-nowrap', 'font-semibold text-danger' => $task->isOverdue(), 'text-ink-2' => ! $task->isOverdue()])>{{ $task->deadline?->format('j M Y') ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-super-admin.card>

            <x-super-admin.card title="Projects" icon="folder">
                @if ($employee->projects->isEmpty())
                    <x-super-admin.empty title="Not on a project team" icon="folder" />
                @else
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($employee->projects as $project)
                            <li><a href="{{ route('super-admin.projects.show', $project) }}" class="inline-flex items-center gap-2 rounded-xl bg-white/70 px-3 py-1.5 text-sm font-medium ring-1 ring-line transition hover:bg-white">{{ $project->name }}<span class="text-xs text-ink-3">{{ $project->status->label() }}</span></a></li>
                        @endforeach
                    </ul>
                @endif
            </x-super-admin.card>

            <x-super-admin.card title="Recent activity" icon="clock">
                @include('super-admin.partials.activity-feed', ['entries' => $recentActivity->each(fn ($entry) => $entry->setRelation('user', $employee))])
            </x-super-admin.card>
        </div>

        <aside class="grid min-w-0 content-start gap-4 xl:col-span-4" aria-label="Employee controls">
            <x-super-admin.card title="Profile" icon="user">
                <dl class="grid gap-3 text-sm">
                    @foreach ([
                        'Department' => $profile?->department?->label(),
                        'Administrator' => $profile?->manager?->name ?? 'Unassigned',
                        'Joined' => $profile?->joined_on?->format('j M Y'),
                        'Phone' => $profile?->phone,
                        'Last sign-in' => $employee->last_login_at ? $employee->last_login_at->format('j M Y, H:i').' · '.$employee->last_login_ip : 'Never',
                    ] as $label => $value)
                        <div class="flex justify-between gap-4">
                            <dt class="text-ink-3">{{ $label }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $value ?? '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-super-admin.card>

            <x-super-admin.card title="Transfer" description="Move them to another administrator or department. The reason is kept in the audit log." icon="swap">
                <form method="POST" action="{{ route('super-admin.employees.transfer', $employee) }}" class="grid gap-4" data-submit-state>
                    @csrf
                    @method('PUT')
                    <x-super-admin.select name="manager_id" id="transfer-manager" label="Administrator" :options="$managers" :selected="$profile?->managed_by" placeholder="No administrator" />
                    <x-super-admin.select name="department" id="transfer-department" label="Department" :options="$departments" :selected="$profile?->department?->value" :placeholder="$profile ? 'Keep current department' : 'Choose a department'" />
                    <x-super-admin.textarea name="reason" id="transfer-reason" label="Reason" required minlength="5" maxlength="500" class="min-h-20" />
                    <x-super-admin.button type="submit" variant="secondary" icon="swap" busy-label="Transferring…">Transfer employee</x-super-admin.button>
                </form>
            </x-super-admin.card>

            <x-super-admin.card title="Security" icon="lock">
                @include('super-admin.partials.account-security', ['account' => $employee])
            </x-super-admin.card>

            <section class="rounded-2xl border border-danger/20 bg-danger-soft/40 p-5 backdrop-blur-xl sm:p-6" aria-labelledby="remove-title">
                <h2 id="remove-title" class="flex items-center gap-2 font-display text-base font-semibold text-[#8a1a12]"><x-super-admin.icon name="trash" class="size-4.5" />Remove employee</h2>
                <p class="mt-2 text-sm leading-relaxed text-ink-2">They can no longer sign in. Their tasks, work updates and history stay on record.</p>
                <form method="POST" action="{{ route('super-admin.employees.destroy', $employee) }}" class="mt-4 grid gap-4" data-submit-state>
                    @csrf
                    @method('DELETE')
                    <x-super-admin.checkbox name="confirm_deletion" :label="'I understand that '.$employee->name.'’s account will be removed.'" required />
                    <x-super-admin.button type="submit" variant="danger" icon="trash" busy-label="Removing…">Remove employee</x-super-admin.button>
                </form>
            </section>
        </aside>
    </div>
@endsection
