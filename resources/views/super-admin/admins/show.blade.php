@extends('layouts.super-admin', ['title' => $administrator->name])

@section('content')
    <a href="{{ route('super-admin.admins.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-3 transition hover:text-ink">
        <x-icon name="arrow-left" class="size-4" />Administrators
    </a>

    <div class="glass mt-4 flex flex-col gap-5 rounded-3xl p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
        <div class="flex min-w-0 items-center gap-4">
            <x-super-admin.avatar :user="$administrator" size="lg" />
            <div class="min-w-0">
                <p class="text-xs font-semibold tracking-[0.12em] text-accent uppercase">Administrator</p>
                <h1 class="mt-1 truncate font-display text-2xl font-semibold tracking-tight">{{ $administrator->name }}</h1>
                <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-ink-3">
                    <span class="truncate">{{ $administrator->email }}</span>
                    <x-super-admin.account-state :user="$administrator" />
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-super-admin.button :href="route('super-admin.admins.edit', $administrator)" variant="secondary" icon="edit">Edit</x-super-admin.button>
            <form method="POST" action="{{ route('super-admin.admins.status', $administrator) }}" data-submit-state>
                @csrf
                @method('PATCH')
                <input type="hidden" name="is_active" value="{{ $administrator->is_active ? 0 : 1 }}">
                @if ($administrator->is_active)
                    <x-super-admin.button type="submit" variant="secondary" icon="x-circle" busy-label="Disabling…">Disable account</x-super-admin.button>
                @else
                    <x-super-admin.button type="submit" icon="check-circle" busy-label="Enabling…">Enable account</x-super-admin.button>
                @endif
            </form>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-super-admin.stat label="Employees managed" :value="$administrator->managed_profiles_count" icon="users" tone="info" />
        <x-super-admin.stat label="Projects responsible for" :value="$administrator->managed_projects_count" icon="folder" tone="success" />
        <x-super-admin.stat label="Tasks created" :value="$administrator->created_tasks_count" icon="tasks" />
        <x-super-admin.stat label="Last sign-in" :value="$administrator->last_login_at?->format('j M') ?? 'Never'" :hint="$administrator->last_login_at ? $administrator->last_login_at->diffForHumans().' · '.($administrator->last_login_ip ?? '') : 'Has not signed in yet'" icon="clock" />
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-12">
        <div class="grid min-w-0 content-start gap-4 xl:col-span-8">
            <x-super-admin.card title="Team" :description="$employees->count().' employees report to '.$administrator->name.'.'" icon="users" :padded="false">
                @if ($employees->isEmpty())
                    <div class="p-6"><x-super-admin.empty title="No employees yet" icon="users">Transfer employees from their profile pages to put them under this administrator.</x-super-admin.empty></div>
                @else
                    <div class="overflow-x-auto">
                        <table class="sa-table">
                            <caption class="sr-only">Employees managed by {{ $administrator->name }}</caption>
                            <thead><tr><th scope="col">Employee</th><th scope="col">Department</th><th scope="col" class="num">Open</th><th scope="col">Completion</th></tr></thead>
                            <tbody>
                                @foreach ($employees as $employee)
                                    <tr>
                                        <td><a href="{{ route('super-admin.employees.show', $employee) }}" class="font-semibold hover:text-accent">{{ $employee->name }}</a><span class="block text-xs text-ink-3">{{ $employee->employeeProfile?->designation }}</span></td>
                                        <td class="text-ink-2">{{ $employee->employeeProfile?->department?->label() ?? '—' }}</td>
                                        <td class="num">{{ $employee->open_tasks_count }}</td>
                                        <td class="w-40">
                                            @if ($employee->completionRate() === null)
                                                <span class="text-xs text-ink-3">No tasks</span>
                                            @else
                                                <div class="flex items-center gap-2"><x-super-admin.meter :value="$employee->completionRate()" :label="$employee->name.' completion'" tone="success" /><span class="text-xs font-semibold tabular-nums">{{ $employee->completionRate() }}%</span></div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-super-admin.card>

            <x-super-admin.card title="Projects" :description="'Projects '.$administrator->name.' is responsible for.'" icon="folder">
                @if ($projects->isEmpty())
                    <x-super-admin.empty title="No projects" icon="folder">Reassign a project to this administrator from the project’s page.</x-super-admin.empty>
                @else
                    <ul class="grid gap-4">
                        @foreach ($projects as $project)
                            <li>
                                <div class="flex items-center justify-between gap-3 text-sm">
                                    <a href="{{ route('super-admin.projects.show', $project) }}" class="truncate font-semibold hover:text-accent">{{ $project->name }}</a>
                                    <span class="shrink-0 text-ink-3">{{ $project->status->label() }} · <span class="font-semibold text-ink tabular-nums">{{ $project->progress() }}%</span></span>
                                </div>
                                <x-super-admin.meter class="mt-2" :value="$project->progress()" :label="$project->name.' progress'" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-super-admin.card>

            <x-super-admin.card title="Recent activity" icon="clock">
                @include('super-admin.partials.activity-feed', ['entries' => $recentActivity->each(fn ($entry) => $entry->setRelation('user', $administrator))])
            </x-super-admin.card>
        </div>

        <aside class="grid min-w-0 content-start gap-4 xl:col-span-4" aria-label="Account controls">
            <x-super-admin.card title="Security" description="Block, unblock or end every session." icon="lock">
                @include('super-admin.partials.account-security', ['account' => $administrator])
            </x-super-admin.card>

            <x-super-admin.card title="Reset password" description="Sets a temporary password they must change at their next sign-in, and signs them out everywhere." icon="key">
                <form method="POST" action="{{ route('super-admin.admins.password', $administrator) }}" class="grid gap-4" data-submit-state>
                    @csrf
                    @method('PUT')
                    <x-super-admin.field name="password" id="reset-password" type="password" label="Temporary password" required maxlength="128" autocomplete="new-password" hint="12+ characters, mixed case, a number and a symbol." />
                    <x-super-admin.button type="submit" variant="secondary" icon="refresh" busy-label="Resetting…">Reset password</x-super-admin.button>
                </form>
                <p class="mt-3 text-xs leading-relaxed text-ink-3">You may be asked to confirm your own password first.</p>
            </x-super-admin.card>

            <section class="rounded-3xl border border-danger/20 bg-danger-soft/40 p-5 backdrop-blur-xl sm:p-6" aria-labelledby="delete-title">
                <h2 id="delete-title" class="flex items-center gap-2 font-display text-base font-semibold text-[#8a1a12]"><x-super-admin.icon name="trash" class="size-4.5" />Delete administrator</h2>
                <p class="mt-2 text-sm leading-relaxed text-ink-2">The account is removed and can no longer sign in. Their employees and projects move to the administrator you choose, so no work is lost. History stays in the audit log.</p>
                <form method="POST" action="{{ route('super-admin.admins.destroy', $administrator) }}" class="mt-4 grid gap-4" data-submit-state>
                    @csrf
                    @method('DELETE')
                    <x-super-admin.select name="successor_id" label="Hand over to" :options="$successors" placeholder="Nobody — leave them unassigned" />
                    <x-super-admin.checkbox name="confirm_deletion" :label="'I understand that '.$administrator->name.'’s account will be deleted.'" required />
                    <x-super-admin.button type="submit" variant="danger" icon="trash" busy-label="Deleting…">Delete administrator</x-super-admin.button>
                </form>
            </section>
        </aside>
    </div>
@endsection
