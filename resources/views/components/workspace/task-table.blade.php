@props([
    // Tasks to list, with `project` (and `assignees` when shown) eager loaded.
    'tasks',
    // Named route of a task's page: admin.tasks.show or employee.tasks.show.
    'route',
    'showAssignee' => true,
    'showDescription' => false,
    // Employee lists: user id => name of whoever assigned each task, with each
    // task's `assignees` limited to the viewer. Shows "Assigned <date> by <name>".
    'assignerNames' => null,
    // Adds View, Edit and Delete links under each task. Only for lists already
    // limited to tasks the viewer manages (the admin task list); the actions
    // themselves are still authorized by App\Policies\TaskPolicy.
    'manage' => false,
    'caption' => 'Tasks',
])

@php
    $actionClasses = 'inline-flex min-h-11 cursor-pointer list-none items-center text-xs font-medium tracking-[0.14em] uppercase transition-colors admin:text-sm admin:tracking-normal admin:normal-case';
@endphp

{{-- Scrolls sideways on narrow screens instead of squeezing the columns. `relative` keeps the
     screen-reader-only labels inside the scroll box so they cannot widen the page. --}}
<div {{ $attributes->class('relative overflow-x-auto border border-paper/10 admin:rounded-xl admin:bg-charcoal admin:shadow-card') }}>
    <table @class(['w-full text-left text-sm', 'min-w-[52rem]' => $showAssignee, 'min-w-[40rem]' => ! $showAssignee])>
        <caption class="sr-only">{{ $caption }}</caption>
        <thead class="border-b border-paper/10 bg-charcoal text-[0.68rem] tracking-[0.18em] text-paper/55 uppercase admin:bg-graphite/60 admin:tracking-[0.08em]">
            <tr>
                <th scope="col" class="px-4 py-3.5 font-medium">ID</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Task</th>
                @if ($showAssignee)
                    <th scope="col" class="px-4 py-3.5 font-medium">Assigned to</th>
                @endif
                <th scope="col" class="px-4 py-3.5 font-medium">Priority</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Deadline</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-paper/8">
            @foreach ($tasks as $task)
                <tr class="align-top transition-colors hover:bg-paper/3">
                    <td class="px-4 py-4 font-display whitespace-nowrap text-paper/60 tabular-nums">{{ $task->reference() }}</td>
                    <td class="max-w-80 px-4 py-4">
                        <a href="{{ route($route, $task) }}" class="font-medium text-paper transition-colors hover:text-brass">{{ $task->title }}</a>
                        @if ($showDescription)
                            <span class="mt-1 block text-paper/70">{{ \Illuminate\Support\Str::limit($task->description, 110) }}</span>
                        @endif
                        <span class="mt-1 block text-paper/55">{{ $task->project?->name ?? 'No project' }}</span>
                        @php($assignment = $assignerNames === null ? null : $task->assignees->first()?->pivot)
                        @if ($assignment?->created_at)
                            <span class="mt-1 block text-xs text-paper/50">
                                Assigned <time datetime="{{ $assignment->created_at->toIso8601String() }}">{{ $assignment->created_at->format('j M Y') }}</time>
                                @isset($assignerNames[$assignment->assigned_by])
                                    by {{ $assignerNames[$assignment->assigned_by] }}
                                @endisset
                            </span>
                        @endif
                        @if ($manage)
                            <div class="mt-1 flex flex-wrap items-start gap-x-4">
                                <a href="{{ route($route, $task) }}" class="{{ $actionClasses }} text-paper/60 hover:text-brass">View<span class="sr-only">&nbsp;task {{ $task->reference() }}</span></a>
                                <a href="{{ route('admin.tasks.edit', $task) }}" class="{{ $actionClasses }} text-paper/60 hover:text-brass">Edit<span class="sr-only">&nbsp;task {{ $task->reference() }}</span></a>
                                <details>
                                    <summary class="{{ $actionClasses }} text-paper/60 hover:text-red-200">Delete<span class="sr-only">&nbsp;task {{ $task->reference() }}</span></summary>
                                    <form method="POST" action="{{ route('admin.tasks.destroy', $task) }}" class="mb-2 grid w-64 gap-3 border border-red-400/30 bg-graphite p-4 admin:rounded-md" data-submit-state>
                                        @csrf
                                        @method('DELETE')
                                        <label class="flex cursor-pointer items-start gap-2 text-sm text-paper/85">
                                            <input type="checkbox" name="confirm_deletion" value="1" class="mt-0.5 size-4 shrink-0 cursor-pointer accent-red-500" required>
                                            Yes, delete task {{ $task->reference() }}
                                        </label>
                                        <x-form.submit variant="danger" busy-label="Deleting…" class="min-h-11">Delete task</x-form.submit>
                                    </form>
                                </details>
                            </div>
                        @endif
                    </td>
                    @if ($showAssignee)
                        <td class="px-4 py-4 text-paper/75">{{ $task->assignees->sortBy('name')->pluck('name')->join(', ') ?: 'Unassigned' }}</td>
                    @endif
                    <td class="px-4 py-4"><x-admin.status-badge :status="$task->priority" /></td>
                    <td class="px-4 py-4 whitespace-nowrap">
                        <time datetime="{{ $task->deadline->toIso8601String() }}" @class(['text-paper/75' => ! $task->isOverdue(), 'font-medium text-red-300' => $task->isOverdue()])>{{ $task->deadline->format('j M Y') }}</time>
                        @if ($task->isOverdue())
                            <span class="mt-1 flex items-center gap-1.5 text-xs text-red-300">
                                <x-icon name="alert" class="size-3.5" />
                                Overdue
                            </span>
                        @endif
                    </td>
                    <td class="px-4 py-4"><x-admin.status-badge :status="$task->status" /></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
