@extends('layouts.workspace', ['title' => $administrator->name])

@section('content')
    <a href="{{ route('admin.admins.index') }}" class="inline-flex min-h-11 items-center gap-3 text-sm text-paper/65 transition-colors hover:text-paper">
        <x-icon name="arrow-left" class="size-4 text-brass" />
        All administrators
    </a>

    <x-workspace.page-header class="mt-6" eyebrow="Administrator" :title="$administrator->name" :description="$administrator->email">
        <x-slot:actions>
            @if ($administrator->is_active)
                <span class="inline-flex items-center gap-2 border border-emerald-300/30 bg-emerald-300/10 px-2.5 py-1 text-[0.68rem] font-medium tracking-[0.14em] text-emerald-200 uppercase">Active</span>
            @else
                <span class="inline-flex items-center gap-2 border border-red-300/30 bg-red-400/10 px-2.5 py-1 text-[0.68rem] font-medium tracking-[0.14em] text-red-200 uppercase">Deactivated</span>
            @endif
            <x-workspace.action :href="route('admin.admins.edit', $administrator)" icon="edit" variant="outline">Edit</x-workspace.action>
        </x-slot:actions>
    </x-workspace.page-header>

    <section class="mt-10" aria-labelledby="responsibilities-title">
        <h2 id="responsibilities-title" class="sr-only">Responsibilities</h2>
        <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <li><x-workspace.stat label="Employees managed" :value="$employees->count()" icon="users" /></li>
            <li><x-workspace.stat label="Projects managed" :value="$projects->count()" icon="folder" /></li>
            <li><x-workspace.stat label="Tasks assigned" :value="$administrator->created_tasks_count" icon="tasks" /></li>
            <li><x-workspace.stat label="Last sign-in" :value="$administrator->last_login_at?->format('j M Y') ?? 'Never'" :note="$administrator->last_login_at?->diffForHumans()" icon="clock" /></li>
        </ul>
    </section>

    <div class="mt-8 grid gap-8 lg:grid-cols-12">
        <div class="grid content-start gap-8 lg:col-span-7">
            <x-workspace.panel title="Employees managed">
                @if ($employees->isEmpty())
                    <p class="text-sm text-paper/55">No employees assigned to this administrator.</p>
                @else
                    <ul class="grid gap-5">
                        @foreach ($employees as $employee)
                            <li class="grid gap-2 text-sm">
                                <div class="flex flex-wrap items-baseline justify-between gap-2">
                                    <a href="{{ route('admin.employees.show', $employee) }}" class="font-medium text-paper transition-colors hover:text-brass">{{ $employee->name }}</a>
                                    <span class="text-paper/60 tabular-nums">{{ $employee->done_tasks_count }}/{{ $employee->assigned_tasks_count }} tasks done</span>
                                </div>
                                <progress class="meter meter-success" max="100" value="{{ $employee->completionRate() ?? 0 }}" aria-label="{{ $employee->name }}: {{ $employee->completionRate() ?? 0 }}% of tasks done">{{ $employee->completionRate() ?? 0 }}%</progress>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-workspace.panel>

            <x-workspace.panel title="Projects managed">
                @if ($projects->isEmpty())
                    <p class="text-sm text-paper/55">No projects assigned to this administrator.</p>
                @else
                    <ul class="grid gap-5">
                        @foreach ($projects as $project)
                            <li class="grid gap-2 text-sm">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <a href="{{ route('admin.projects.show', $project) }}" class="font-medium text-paper transition-colors hover:text-brass">{{ $project->name }}</a>
                                    <span class="flex items-center gap-3">
                                        <span class="text-paper/60 tabular-nums">{{ $project->progress() }}%</span>
                                        <x-admin.status-badge :status="$project->status" />
                                    </span>
                                </div>
                                <progress class="meter" max="100" value="{{ $project->progress() }}" aria-label="{{ $project->name }}: {{ $project->progress() }}% complete">{{ $project->progress() }}%</progress>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-workspace.panel>
        </div>

        <div class="grid content-start gap-8 lg:col-span-5">
            <x-workspace.panel title="Activity">
                <x-workspace.activity-list :entries="$recentActivity" :show-user="false" />
                <div class="mt-6 text-paper">{{ $recentActivity->links() }}</div>
            </x-workspace.panel>

            <x-workspace.panel title="Account access">
                <form method="POST" action="{{ route('admin.admins.status', $administrator) }}" class="grid gap-3" data-submit-state>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="is_active" value="{{ $administrator->is_active ? '0' : '1' }}">
                    <p class="text-sm leading-relaxed text-paper/65">
                        {{ $administrator->is_active ? 'A deactivated administrator is signed out immediately and cannot sign in until reactivated. Their employees and projects stay assigned to them.' : 'Reactivating lets the administrator sign in again.' }}
                    </p>
                    <x-form.submit :variant="$administrator->is_active ? 'danger' : 'primary'" :busy-label="$administrator->is_active ? 'Deactivating…' : 'Activating…'">
                        {{ $administrator->is_active ? 'Deactivate account' : 'Activate account' }}
                    </x-form.submit>
                </form>
            </x-workspace.panel>
        </div>
    </div>
@endsection
