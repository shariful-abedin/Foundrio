@props([
    // Tasks to list, with `project` (and `assignees` when shown) eager loaded.
    'tasks',
    // Named route of a task's page: admin.tasks.show or employee.tasks.show.
    'route',
    'showAssignee' => true,
    'caption' => 'Tasks',
])

{{-- Scrolls sideways on narrow screens instead of squeezing the columns. --}}
<div {{ $attributes->class('overflow-x-auto border border-paper/10') }}>
    <table @class(['w-full text-left text-sm', 'min-w-[52rem]' => $showAssignee, 'min-w-[40rem]' => ! $showAssignee])>
        <caption class="sr-only">{{ $caption }}</caption>
        <thead class="border-b border-paper/10 bg-charcoal text-[0.68rem] tracking-[0.18em] text-paper/55 uppercase">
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
                        <span class="mt-1 block text-paper/55">{{ $task->project?->name ?? 'No project' }}</span>
                    </td>
                    @if ($showAssignee)
                        <td class="px-4 py-4 text-paper/75">{{ $task->assignees->pluck('name')->join(', ') ?: 'Unassigned' }}</td>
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
