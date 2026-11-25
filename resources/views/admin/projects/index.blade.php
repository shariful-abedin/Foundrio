@php
    $isFiltered = $search !== '' || $status !== null || $managerId !== null;
    $isSuperAdmin = auth()->user()->isSuperAdmin();
@endphp

@extends('layouts.workspace', ['title' => 'Projects'])

@section('content')
    <x-workspace.page-header
        eyebrow="Administration"
        title="Projects"
        :description="$isSuperAdmin ? 'Every company project, its responsible administrator and its progress.' : 'The projects you are responsible for and their progress.'"
    >
        <x-slot:actions>
            @can('create', \App\Models\Project::class)
                <x-workspace.action :href="route('admin.projects.create')" icon="plus">New project</x-workspace.action>
            @endcan
        </x-slot:actions>
    </x-workspace.page-header>

    <ul class="mt-10 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <li><x-workspace.stat label="All projects" :value="$summary['total']" icon="folder" :href="route('admin.projects.index')" /></li>
        <li><x-workspace.stat label="Pending" :value="$summary['pending']" note="Not started yet" icon="clock" :href="route('admin.projects.index', ['status' => 'pending'])" /></li>
        <li><x-workspace.stat label="Ongoing" :value="$summary['ongoing']" note="In design or under construction" icon="crane" /></li>
        <li><x-workspace.stat label="Completed" :value="$summary['completed']" icon="quality" :href="route('admin.projects.index', ['status' => 'completed'])" /></li>
    </ul>

    <form method="GET" action="{{ route('admin.projects.index') }}" @class(['mt-8 grid items-end gap-4 rounded-xl border border-paper/10 bg-charcoal p-5 shadow-card sm:p-6 md:grid-cols-2', 'xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_auto]' => $isSuperAdmin, 'xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_auto]' => ! $isSuperAdmin]) role="search" aria-label="Search and filter projects">
        <x-form.input tone="dark" name="search" type="search" label="Search" :value="$search" placeholder="Project, client or location" maxlength="100" />
        <x-form.select tone="dark" name="status" label="Status" :options="$statuses" :selected="$status?->value" placeholder="All statuses" />
        @if ($isSuperAdmin)
            <x-form.select tone="dark" name="manager" label="Responsible admin" :options="$managers" :selected="$managerId" placeholder="Any administrator" />
        @endif
        <div class="flex items-center gap-4">
            <x-form.submit variant="primary" class="sm:w-auto">Apply</x-form.submit>
            @if ($isFiltered)
                <a href="{{ route('admin.projects.index') }}" class="text-sm whitespace-nowrap text-paper/65 underline-offset-4 transition-colors hover:text-paper hover:underline">Clear filters</a>
            @endif
        </div>
    </form>

    @if ($projects->isEmpty())
        <x-workspace.empty :icon="$isFiltered ? 'search' : 'folder'" :title="$isFiltered ? 'No projects match these filters' : 'No projects yet'" class="mt-8">
            {{ $isFiltered ? 'Try a different search term, or clear the filters.' : 'Projects you create will be listed here.' }}
        </x-workspace.empty>
    @else
        <ul class="mt-8 grid gap-4 lg:grid-cols-2 2xl:grid-cols-3">
            @foreach ($projects as $project)
                {{-- The title link stretches over the whole card, so anywhere on it opens the project. --}}
                <li class="group relative flex flex-col rounded-xl border border-paper/10 bg-charcoal p-6 shadow-card transition duration-300 ease-architect hover:-translate-y-0.5 hover:border-brass/50 hover:shadow-card-raised">
                    <div class="flex items-start justify-between gap-4">
                        <p class="font-display text-sm text-paper/55 tabular-nums">{{ $project->reference() }}</p>
                        <x-admin.status-badge :status="$project->status" />
                    </div>
                    <h2 class="mt-4 font-display text-xl leading-snug font-medium">
                        <a href="{{ route('admin.projects.show', $project) }}" class="transition-colors group-hover:text-brass after:absolute after:inset-0 after:rounded-xl">{{ $project->name }}</a>
                    </h2>
                    <p class="mt-2 text-sm text-paper/60">{{ $project->client ?? 'No client recorded' }} · {{ $project->location }}</p>

                    <div class="mt-6">
                        <div class="flex items-baseline justify-between text-sm">
                            <span class="text-paper/60">Progress</span>
                            <span class="font-medium tabular-nums">{{ $project->progress() }}%</span>
                        </div>
                        <progress class="meter mt-2" max="100" value="{{ $project->progress() }}" aria-label="{{ $project->name }}: {{ $project->progress() }}% complete">{{ $project->progress() }}%</progress>
                        <p class="mt-2 text-xs text-paper/50">{{ $project->done_tasks_count }} of {{ trans_choice('{0} no tasks|{1} :count task|[2,*] :count tasks', $project->tasks_count) }} done</p>
                    </div>

                    <dl class="mt-6 grid grid-cols-3 gap-4 border-t border-paper/10 pt-5 text-sm">
                        <div>
                            <dt class="text-paper/50">Responsible</dt>
                            <dd class="mt-1 truncate">{{ $project->manager?->name ?? 'Unassigned' }}</dd>
                        </div>
                        <div>
                            <dt class="text-paper/50">Team</dt>
                            <dd class="mt-1 tabular-nums">{{ $project->members_count }}</dd>
                        </div>
                        <div>
                            <dt class="text-paper/50">Due</dt>
                            <dd class="mt-1">{{ $project->due_date?->format('j M Y') ?? '—' }}</dd>
                        </div>
                    </dl>
                </li>
            @endforeach
        </ul>

        <div class="mt-8 text-paper">{{ $projects->links() }}</div>
    @endif
@endsection
