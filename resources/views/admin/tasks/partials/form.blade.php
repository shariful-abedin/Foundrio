{{-- Fields shared by the create and edit task forms. $task is null when creating. --}}
<x-workspace.panel title="Task">
    <div class="grid gap-6 md:grid-cols-2">
        <div class="md:col-span-2">
            <x-form.input tone="dark" name="title" label="Title" :value="old('title', $task?->title)" required maxlength="200" />
        </div>
        <div class="md:col-span-2">
            <x-form.textarea tone="dark" name="description" label="Description" :value="old('description', $task?->description)" hint="What needs to be done, and what “done” looks like." required maxlength="5000" />
        </div>
        <x-form.select tone="dark" name="assignee_id" label="Assign to" :options="$employees" :selected="old('assignee_id', $task?->assignees->first()?->id ?? $selectedEmployeeId ?? null)" placeholder="Choose an employee" required />
        <x-form.select tone="dark" name="project_id" label="Project" :options="$projects" :selected="old('project_id', $task?->project_id ?? $selectedProjectId ?? null)" placeholder="Not part of a project" />
    </div>
</x-workspace.panel>

<x-workspace.panel title="Priority and schedule">
    <div class="grid gap-6 md:grid-cols-3">
        <x-form.select tone="dark" name="priority" label="Priority" :options="$priorities" :selected="old('priority', $task?->priority?->value ?? 'medium')" required />
        <x-form.input tone="dark" name="start_date" type="date" label="Start date" :value="old('start_date', $task?->start_date?->toDateString() ?? ($task === null ? now()->toDateString() : null))" />
        <x-form.input tone="dark" name="deadline" type="date" label="Deadline" :value="old('deadline', $task?->deadline?->toDateString())" :min="$task === null ? now()->toDateString() : null" hint="Due by the end of this day." required />
    </div>
</x-workspace.panel>
