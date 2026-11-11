{{-- Fields shared by the create and edit task forms. $task is null when creating. --}}
@php
    $selectedAssignees = collect(old('assignee_ids', $task?->assignees->pluck('id')->all() ?? array_filter([$selectedEmployeeId ?? null])))->map(fn ($id) => (int) $id)->all();
@endphp

<x-workspace.panel title="Task">
    <div class="grid gap-6 md:grid-cols-2">
        <div class="md:col-span-2">
            <x-form.input tone="dark" name="title" label="Title" :value="old('title', $task?->title)" required maxlength="200" />
        </div>
        <div class="md:col-span-2">
            <x-form.textarea tone="dark" name="description" label="Description" :value="old('description', $task?->description)" hint="What needs to be done, and what “done” looks like." required maxlength="5000" />
        </div>
        <x-form.select tone="dark" name="project_id" label="Project" :options="$projects" :selected="old('project_id', $task?->project_id ?? $selectedProjectId ?? null)" placeholder="Not part of a project" />
    </div>
</x-workspace.panel>

<x-workspace.panel title="Assign to">
    <fieldset @error('assignee_ids') aria-describedby="assignee_ids-error" @enderror>
        <legend class="text-sm leading-relaxed text-paper/65">Choose one or more employees. Each of them sees the task on their dashboard and is notified.</legend>
        @if ($employees->isEmpty())
            <p class="mt-3 text-sm text-paper/55">There are no active employees to assign yet.</p>
        @else
            <div class="mt-4 grid max-h-80 gap-2 overflow-y-auto rounded-md border border-paper/10 p-3 sm:grid-cols-2">
                @foreach ($employees as $employee)
                    <label class="flex cursor-pointer items-start gap-3 rounded p-2 text-sm transition-colors hover:bg-paper/5">
                        <input type="checkbox" name="assignee_ids[]" value="{{ $employee->id }}" class="mt-0.5 size-4 shrink-0 cursor-pointer accent-brass" @checked(in_array($employee->id, $selectedAssignees, true))>
                        <span>
                            <span class="block font-medium">{{ $employee->name }}</span>
                            <span class="block text-paper/55">{{ $employee->employeeProfile?->designation ?? 'Employee' }}</span>
                            @unless ($employee->is_active)
                                <span class="block text-red-200">Deactivated — can stay on this task but not be added again</span>
                            @endunless
                        </span>
                    </label>
                @endforeach
            </div>
        @endif
        @error('assignee_ids')
            <p id="assignee_ids-error" class="mt-2 text-sm text-red-300">{{ $message }}</p>
        @enderror
        @error('assignee_ids.*')
            <p class="mt-2 text-sm text-red-300">{{ $message }}</p>
        @enderror
    </fieldset>
</x-workspace.panel>

<x-workspace.panel title="Priority and schedule">
    <div class="grid gap-6 md:grid-cols-3">
        <x-form.select tone="dark" name="priority" label="Priority" :options="$priorities" :selected="old('priority', $task?->priority?->value ?? 'medium')" required />
        <x-form.input tone="dark" name="start_date" type="date" label="Start date" :value="old('start_date', $task?->start_date?->toDateString() ?? ($task === null ? now()->toDateString() : null))" />
        <x-form.input tone="dark" name="deadline" type="date" label="Deadline" :value="old('deadline', $task?->deadline?->toDateString())" :min="$task === null ? now()->toDateString() : null" hint="Due by the end of this day." required />
    </div>
</x-workspace.panel>
