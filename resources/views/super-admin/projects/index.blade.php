@extends('layouts.super-admin', ['title' => 'Projects'])

@section('content')
    <x-super-admin.page-header eyebrow="Operations" title="Projects" description="Every company project. Approve new projects, reassign them, override decisions and close them from each project’s page.">
        <x-slot:actions>
            <x-super-admin.button :href="route('admin.projects.create')" variant="secondary" icon="plus">New project (admin workspace)</x-super-admin.button>
        </x-slot:actions>
    </x-super-admin.page-header>

    <div class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-5">
        <x-super-admin.stat label="All projects" :value="$summary['total']" icon="folder" />
        <x-super-admin.stat label="Active" :value="$summary['ongoing']" icon="trending-up" tone="info" :href="route('super-admin.projects.index', ['status' => 'under_construction'])" />
        <x-super-admin.stat label="Pending" :value="$summary['pending']" icon="clock" :href="route('super-admin.projects.index', ['status' => 'pending'])" />
        <x-super-admin.stat label="Completed" :value="$summary['completed']" icon="check-circle" tone="success" :href="route('super-admin.projects.index', ['status' => 'completed'])" />
        <x-super-admin.stat label="Awaiting approval" :value="$awaitingApproval" icon="flag" :tone="$awaitingApproval > 0 ? 'warning' : 'neutral'" :href="route('super-admin.projects.index', ['approval' => 'pending'])" class="col-span-2 lg:col-span-1" />
    </div>

    <x-super-admin.filters class="mt-6" :action="route('super-admin.projects.index')" :search="$search" search-placeholder="Search by name, client or location" :active="$search !== '' || $status || $manager || $approval">
        <x-super-admin.select name="status" label="Status" compact :options="$statuses" :selected="$status?->value" placeholder="Any status" />
        <x-super-admin.select name="manager" label="Administrator" compact :options="$managers" :selected="$manager" placeholder="Any administrator" />
        <x-super-admin.select name="approval" label="Approval" compact :options="['pending' => 'Awaiting approval', 'approved' => 'Approved']" :selected="$approval" placeholder="Any approval" />
    </x-super-admin.filters>

    @if ($projects->isEmpty())
        <x-super-admin.card class="mt-4"><x-super-admin.empty title="No projects found" icon="folder">Try another search or filter.</x-super-admin.empty></x-super-admin.card>
    @else
        <ul class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 2xl:grid-cols-3">
            @foreach ($projects as $project)
                @php $isLate = $project->due_date?->isPast() && $project->status !== \App\Enums\ProjectStatus::Completed; @endphp
                <li>
                    <a href="{{ route('super-admin.projects.show', $project) }}" class="glass group flex h-full flex-col gap-4 rounded-3xl p-5 transition duration-300 hover:-translate-y-0.5 hover:shadow-[var(--shadow-float)]">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-ink-3">{{ $project->reference() }} · {{ $project->category->label() }}</p>
                                <h2 class="mt-1 truncate font-display text-base font-semibold text-ink group-hover:text-accent">{{ $project->name }}</h2>
                                <p class="mt-0.5 truncate text-sm text-ink-3">{{ $project->client ?? 'No client' }} · {{ $project->location }}</p>
                            </div>
                            <x-super-admin.badge :tone="$project->status->tone()" class="shrink-0">{{ $project->status->label() }}</x-super-admin.badge>
                        </div>

                        <div>
                            <div class="flex items-center justify-between text-xs text-ink-3">
                                <span>{{ $project->done_tasks_count }} of {{ $project->tasks_count }} tasks done</span>
                                <span class="font-semibold text-ink tabular-nums">{{ $project->progress() }}%</span>
                            </div>
                            <x-super-admin.meter class="mt-1.5" :value="$project->progress()" :label="$project->name.' progress'" :tone="$isLate ? 'warning' : 'series'" />
                        </div>

                        <div class="mt-auto flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3 text-xs">
                            <span class="inline-flex items-center gap-1.5 text-ink-2"><x-super-admin.icon name="shield" class="size-3.5 text-ink-3" />{{ $project->manager?->name ?? 'Unassigned' }}</span>
                            @if ($project->isApproved())
                                <x-super-admin.badge tone="success">Approved</x-super-admin.badge>
                            @elseif ($project->status !== \App\Enums\ProjectStatus::Completed)
                                <x-super-admin.badge tone="warning">Awaiting approval</x-super-admin.badge>
                            @endif
                            <span @class(['inline-flex items-center gap-1.5', 'font-semibold text-danger' => $isLate, 'text-ink-3' => ! $isLate])><x-icon name="calendar" class="size-3.5" />{{ $project->due_date ? ($isLate ? 'Overdue ' : 'Due ').$project->due_date->format('j M Y') : 'No due date' }}</span>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif

    <div class="mt-6">{{ $projects->links('super-admin.partials.pagination') }}</div>
@endsection
