@use('Illuminate\Support\Number')

@php
    /** @var \App\Models\Project $project */
    $details = [
        'Client' => $project->client,
        'Location' => $project->location,
        'Category' => $project->category->label(),
        'Responsible administrator' => $project->manager?->name ?? 'Unassigned',
        'Start date' => $project->start_date?->format('j F Y'),
        'Due date' => $project->due_date?->format('j F Y'),
        'Completed on' => $project->completion_date?->format('j F Y'),
        'Budget' => $project->budget !== null ? Number::currency((float) $project->budget, 'BDT') : null,
    ];
@endphp

@extends('layouts.workspace', ['title' => $project->name])

@section('content')
    <a href="{{ route('admin.projects.index') }}" class="inline-flex min-h-11 items-center gap-3 text-sm text-paper/65 transition-colors hover:text-paper">
        <x-icon name="arrow-left" class="size-4 text-brass" />
        All projects
    </a>

    <x-workspace.page-header class="mt-6" :eyebrow="'Project '.$project->reference()" :title="$project->name" :description="$project->summary">
        <x-slot:actions>
            <x-admin.status-badge :status="$project->status" />
            @can('create', \App\Models\Task::class)
                <x-workspace.action :href="route('admin.tasks.create', ['project' => $project->id])" icon="plus">Add task</x-workspace.action>
            @endcan
            @can('update', $project)
                <x-workspace.action :href="route('admin.projects.edit', $project)" icon="edit" variant="outline">Edit</x-workspace.action>
            @endcan
        </x-slot:actions>
    </x-workspace.page-header>

    <section class="mt-10 rounded-xl border border-paper/10 bg-charcoal p-6 shadow-card" aria-labelledby="progress-title">
        <div class="flex flex-wrap items-baseline justify-between gap-4">
            <h2 id="progress-title" class="text-base font-semibold text-paper">Progress</h2>
            <p class="font-display text-3xl font-medium tabular-nums">{{ $project->progress() }}%</p>
        </div>
        <progress class="meter mt-4" max="100" value="{{ $project->progress() }}" aria-label="{{ $project->progress() }}% complete">{{ $project->progress() }}%</progress>
        <p class="mt-3 text-sm text-paper/55">{{ $project->done_tasks_count }} of {{ trans_choice('{0} no tasks|{1} :count task|[2,*] :count tasks', $project->tasks_count) }} completed</p>
    </section>

    <div class="mt-8 grid grid-cols-1 gap-8 xl:grid-cols-12">
        <div class="grid grid-cols-1 content-start gap-8 xl:col-span-8">
            <x-workspace.panel title="Description">
                <p class="leading-relaxed break-words whitespace-pre-line text-paper/85">{{ $project->description }}</p>
            </x-workspace.panel>

            <section aria-labelledby="tasks-title">
                <h2 id="tasks-title" class="font-display text-xl font-semibold tracking-tight">Tasks</h2>
                @if ($tasks->isEmpty())
                    <x-workspace.empty icon="tasks" title="No tasks in this project yet" class="mt-6">
                        @can('create', \App\Models\Task::class)
                            <a href="{{ route('admin.tasks.create', ['project' => $project->id]) }}" class="text-brass underline-offset-4 hover:underline">Assign the first task</a>
                        @endcan
                    </x-workspace.empty>
                @else
                    <x-workspace.task-table :tasks="$tasks" route="admin.tasks.show" caption="Tasks in this project" class="mt-6" />
                @endif
            </section>

            <x-workspace.panel title="Project updates" id="updates">
                @can('update', $project)
                    <form method="POST" action="{{ route('admin.projects.updates.store', $project) }}" class="grid gap-4" data-submit-state>
                        @csrf
                        <x-form.textarea tone="dark" name="body" label="Post an update" :value="old('body')" required maxlength="5000" class="min-h-28" placeholder="Progress on site, decisions made, what happens next…" />
                        <x-form.submit variant="primary" busy-label="Posting…" class="sm:w-auto sm:justify-self-start">Post update</x-form.submit>
                    </form>
                @endcan

                @if ($project->updates->isEmpty())
                    <p class="mt-6 text-sm text-paper/55">No updates posted yet.</p>
                @else
                    <ol class="mt-8 grid gap-6">
                        @foreach ($project->updates as $update)
                            <li class="border-l-2 border-brass/50 pl-5">
                                <p class="text-sm text-paper/55">
                                    <span class="font-medium text-paper">{{ $update->author->name }}</span>
                                    · <time datetime="{{ $update->created_at->toIso8601String() }}">{{ $update->created_at->format('j M Y, g:i a') }}</time>
                                </p>
                                <p class="mt-2 leading-relaxed break-words whitespace-pre-line text-paper/85">{{ $update->body }}</p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-workspace.panel>
        </div>

        <aside class="grid grid-cols-1 content-start gap-8 xl:col-span-4" aria-label="Project details">
            <x-workspace.panel title="Details">
                <dl class="grid gap-4 text-sm">
                    @foreach ($details as $label => $value)
                        <div>
                            <dt class="text-paper/55">{{ $label }}</dt>
                            <dd class="mt-1 break-words">{{ $value ?? '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-workspace.panel>

            <x-workspace.panel title="Team">
                @if ($project->members->isEmpty())
                    <p class="text-sm text-paper/55">No employees on the team yet.</p>
                @else
                    <ul class="grid gap-3 text-sm">
                        @foreach ($project->members as $member)
                            <li>
                                @can('viewEmployee', $member)
                                    <a href="{{ route('admin.employees.show', $member) }}" class="font-medium text-paper transition-colors hover:text-brass">{{ $member->name }}</a>
                                @else
                                    <span class="font-medium">{{ $member->name }}</span>
                                @endcan
                                <span class="block text-paper/55">{{ $member->employeeProfile?->designation ?? 'Employee' }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-workspace.panel>

            @if ($finances !== null)
                <x-workspace.panel title="Project finances">
                    <dl class="grid gap-4 text-sm">
                        <div class="flex justify-between gap-4"><dt class="text-paper/55">Revenue received</dt><dd class="tabular-nums">{{ Number::currency($finances['revenue'], 'BDT') }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-paper/55">Expenses</dt><dd class="tabular-nums">{{ Number::currency($finances['expenses'], 'BDT') }}</dd></div>
                        <div class="flex justify-between gap-4 border-t border-paper/10 pt-4 font-medium"><dt>Net</dt><dd class="tabular-nums">{{ Number::currency($finances['revenue'] - $finances['expenses'], 'BDT') }}</dd></div>
                    </dl>
                </x-workspace.panel>
            @endif

            @can('delete', $project)
                <section class="rounded-xl border border-red-400/30 bg-red-500/5 p-6" aria-labelledby="delete-title">
                    <h2 id="delete-title" class="text-base font-semibold text-red-200">Delete project</h2>
                    <p class="mt-3 text-sm leading-relaxed text-paper/65">The project leaves every list. Its tasks stay on record.</p>

                    <form method="POST" action="{{ route('admin.projects.destroy', $project) }}" class="mt-5 grid gap-4" data-submit-state>
                        @csrf
                        @method('DELETE')
                        <div>
                            <label class="flex cursor-pointer items-start gap-3 text-sm text-paper/85">
                                <input type="checkbox" name="confirm_deletion" value="1" class="mt-0.5 size-4 shrink-0 cursor-pointer accent-red-500" required @error('confirm_deletion') aria-invalid="true" aria-describedby="confirm_deletion-error" @enderror>
                                Yes, delete project {{ $project->reference() }}
                            </label>
                            @error('confirm_deletion')
                                <p id="confirm_deletion-error" class="mt-2 text-sm leading-relaxed text-red-300">{{ $message }}</p>
                            @enderror
                        </div>
                        <x-form.submit variant="danger" busy-label="Deleting…">Delete project</x-form.submit>
                    </form>
                </section>
            @endcan
        </aside>
    </div>
@endsection
