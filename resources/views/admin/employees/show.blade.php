@php
    /** @var \App\Models\User $employee */
    $profile = $employee->employeeProfile;
    $details = [
        'Staff code' => $profile?->employee_code,
        'Email' => $employee->email,
        'Phone' => $profile?->phone,
        'Department' => $profile?->department?->label(),
        'Joined' => $profile?->joined_on?->format('j F Y'),
        'Managed by' => $profile?->manager?->name ?? 'Unassigned',
        'Last sign-in' => $employee->last_login_at?->format('j M Y, g:i a') ?? 'Never',
        'Address' => $profile?->address,
    ];
@endphp

@extends('layouts.workspace', ['title' => $employee->name])

@section('content')
    <a href="{{ route('admin.employees.index') }}" class="inline-flex min-h-11 items-center gap-3 text-sm text-paper/65 transition-colors hover:text-paper">
        <x-icon name="arrow-left" class="size-4 text-brass" />
        All employees
    </a>

    <x-workspace.page-header class="mt-6" :eyebrow="$profile?->designation ?? 'Employee'" :title="$employee->name">
        <x-slot:actions>
            @if ($employee->is_active)
                <span class="inline-flex items-center gap-2 border border-emerald-300/30 bg-emerald-300/10 px-2.5 py-1 text-[0.68rem] font-medium tracking-[0.14em] text-emerald-200 uppercase">Active</span>
            @else
                <span class="inline-flex items-center gap-2 border border-red-300/30 bg-red-400/10 px-2.5 py-1 text-[0.68rem] font-medium tracking-[0.14em] text-red-200 uppercase">Deactivated</span>
            @endif
            <x-workspace.action :href="route('admin.tasks.create', ['employee' => $employee->id])" icon="plus">Assign task</x-workspace.action>
            @can('updateEmployee', $employee)
                <x-workspace.action :href="route('admin.employees.edit', $employee)" icon="edit" variant="outline">Edit</x-workspace.action>
            @endcan
        </x-slot:actions>
    </x-workspace.page-header>

    <section class="mt-10" aria-labelledby="performance-title">
        <h2 id="performance-title" class="sr-only">Performance</h2>
        <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <li><x-workspace.stat label="Assigned tasks" :value="$employee->assigned_tasks_count" icon="tasks" /></li>
            <li><x-workspace.stat label="Completed" :value="$employee->done_tasks_count" :note="($employee->completionRate() ?? 0).'% completion rate'" icon="check-square" /></li>
            <li><x-workspace.stat label="Pending" :value="$employee->open_tasks_count" icon="clock" /></li>
            <li><x-workspace.stat label="Overdue" :value="$employee->overdue_tasks_count" icon="alert" :alert="$employee->overdue_tasks_count > 0" /></li>
            <li><x-workspace.stat label="On time" :value="$employee->onTimeRate() === null ? '—' : $employee->onTimeRate().'%'" note="Completed by the deadline" icon="calendar" /></li>
        </ul>
    </section>

    <div class="mt-8 grid gap-8 lg:grid-cols-12">
        <div class="grid content-start gap-8 lg:col-span-8">
            <section aria-labelledby="tasks-title">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <h2 id="tasks-title" class="font-display text-2xl font-medium tracking-tight">Tasks</h2>
                    <a href="{{ route('admin.tasks.index', ['employee' => $employee->id]) }}" class="link-arrow text-paper/75 transition-colors hover:text-paper">
                        <span>All of {{ $employee->name }}’s tasks</span>
                        <x-icon name="arrow-right" class="size-4 text-brass" />
                    </a>
                </div>
                @if ($tasks->isEmpty())
                    <x-workspace.empty title="No tasks assigned yet" class="mt-6" />
                @else
                    <x-workspace.task-table :tasks="$tasks" route="admin.tasks.show" :show-assignee="false" :caption="$employee->name.'’s tasks'" class="mt-6" />
                @endif
            </section>

            <x-workspace.panel title="Recent activity">
                <x-workspace.activity-list :entries="$recentActivity" :show-user="false" />
            </x-workspace.panel>
        </div>

        <aside class="grid content-start gap-8 lg:col-span-4" aria-label="Employee details">
            <x-workspace.panel title="Profile">
                <dl class="grid gap-4 text-sm">
                    @foreach ($details as $label => $value)
                        <div>
                            <dt class="text-paper/55">{{ $label }}</dt>
                            <dd class="mt-1 break-words">{{ $value ?? 'Not provided' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-workspace.panel>

            <x-workspace.panel title="Projects">
                @if ($employee->projects->isEmpty())
                    <p class="text-sm text-paper/55">Not on any project team.</p>
                @else
                    <ul class="grid gap-3 text-sm">
                        @foreach ($employee->projects as $project)
                            <li class="flex items-center justify-between gap-3">
                                @can('view', $project)
                                    <a href="{{ route('admin.projects.show', $project) }}" class="font-medium text-paper transition-colors hover:text-brass">{{ $project->name }}</a>
                                @else
                                    <span class="font-medium">{{ $project->name }}</span>
                                @endcan
                                <x-admin.status-badge :status="$project->status" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-workspace.panel>

            @can('updateEmployee', $employee)
                <x-workspace.panel title="Account access">
                    <form method="POST" action="{{ route('admin.employees.status', $employee) }}" class="grid gap-3" data-submit-state>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $employee->is_active ? '0' : '1' }}">
                        <p class="text-sm leading-relaxed text-paper/65">
                            {{ $employee->is_active ? 'A deactivated employee is signed out immediately and cannot sign in until reactivated.' : 'Reactivating lets the employee sign in again.' }}
                        </p>
                        <x-form.submit :variant="$employee->is_active ? 'danger' : 'primary'" :busy-label="$employee->is_active ? 'Deactivating…' : 'Activating…'">
                            {{ $employee->is_active ? 'Deactivate account' : 'Activate account' }}
                        </x-form.submit>
                    </form>
                </x-workspace.panel>
            @endcan

            @can('deleteEmployee', $employee)
                <section class="border border-red-400/30 bg-red-500/5 p-6" aria-labelledby="delete-title">
                    <h2 id="delete-title" class="text-[0.7rem] font-medium tracking-[0.22em] text-red-200 uppercase">Delete employee</h2>
                    <p class="mt-3 text-sm leading-relaxed text-paper/65">The account is removed and can no longer sign in. Tasks and history stay on record.</p>

                    <form method="POST" action="{{ route('admin.employees.destroy', $employee) }}" class="mt-5 grid gap-4" data-submit-state>
                        @csrf
                        @method('DELETE')
                        <div>
                            <label class="flex cursor-pointer items-start gap-3 text-sm text-paper/85">
                                <input type="checkbox" name="confirm_deletion" value="1" class="mt-0.5 size-4 shrink-0 cursor-pointer accent-red-500" required @error('confirm_deletion') aria-invalid="true" aria-describedby="confirm_deletion-error" @enderror>
                                Yes, delete {{ $employee->name }}’s account
                            </label>
                            @error('confirm_deletion')
                                <p id="confirm_deletion-error" class="mt-2 text-sm leading-relaxed text-red-300">{{ $message }}</p>
                            @enderror
                        </div>
                        <x-form.submit variant="danger" busy-label="Deleting…">Delete employee</x-form.submit>
                    </form>
                </section>
            @endcan
        </aside>
    </div>
@endsection
