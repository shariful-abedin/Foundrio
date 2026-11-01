{{-- Fields shared by the create and edit project forms. $project is null when creating. --}}
@php
    $selectedMembers = collect(old('member_ids', $project?->members->pluck('id')->all() ?? []))->map(fn ($id) => (int) $id)->all();
@endphp

<x-workspace.panel title="Project">
    <div class="grid gap-6 md:grid-cols-2">
        <div class="md:col-span-2">
            <x-form.input tone="dark" name="name" label="Project name" :value="old('name', $project?->name)" required maxlength="180" />
        </div>
        <x-form.input tone="dark" name="client" label="Client" :value="old('client', $project?->client)" maxlength="180" />
        <x-form.input tone="dark" name="location" label="Site location" :value="old('location', $project?->location)" required maxlength="180" />
        <x-form.select tone="dark" name="category" label="Category" :options="$categories" :selected="old('category', $project?->category?->value)" placeholder="Choose a category" required />
        <x-form.select tone="dark" name="status" label="Status" :options="$statuses" :selected="old('status', $project?->status?->value ?? 'pending')" required />
        <div class="md:col-span-2">
            <x-form.input tone="dark" name="summary" label="Summary" :value="old('summary', $project?->summary)" hint="One line, shown in project lists." required maxlength="300" />
        </div>
        <div class="md:col-span-2">
            <x-form.textarea tone="dark" name="description" label="Description" :value="old('description', $project?->description)" required maxlength="10000" />
        </div>
    </div>
</x-workspace.panel>

<x-workspace.panel title="Schedule and budget">
    <div class="grid gap-6 md:grid-cols-3">
        <x-form.input tone="dark" name="start_date" type="date" label="Start date" :value="old('start_date', $project?->start_date?->toDateString())" />
        <x-form.input tone="dark" name="due_date" type="date" label="Due date" :value="old('due_date', $project?->due_date?->toDateString())" />
        <x-form.input tone="dark" name="budget" type="number" label="Budget (BDT)" :value="old('budget', $project?->budget)" min="0" step="0.01" inputmode="decimal" />
    </div>
</x-workspace.panel>

<x-workspace.panel title="Responsibility and team">
    <div class="grid gap-6">
        @if ($managers !== [])
            <x-form.select
                tone="dark"
                name="manager_id"
                label="Responsible administrator"
                :options="$managers"
                :selected="old('manager_id', $project?->manager_id)"
                placeholder="Not assigned to an administrator"
                hint="The administrator who manages this project and its tasks."
                class="md:max-w-md"
            />
        @endif

        <fieldset>
            <legend class="text-[0.7rem] font-medium tracking-[0.2em] text-paper/65 uppercase">Team members</legend>
            @if ($employees->isEmpty())
                <p class="mt-3 text-sm text-paper/55">There are no active employees to add yet.</p>
            @else
                <div class="mt-3 grid max-h-80 gap-2 overflow-y-auto border border-paper/10 p-3 sm:grid-cols-2">
                    @foreach ($employees as $employee)
                        <label class="flex cursor-pointer items-start gap-3 p-2 text-sm transition-colors hover:bg-paper/5">
                            <input type="checkbox" name="member_ids[]" value="{{ $employee->id }}" class="mt-0.5 size-4 shrink-0 cursor-pointer accent-brass" @checked(in_array($employee->id, $selectedMembers, true))>
                            <span>
                                <span class="block font-medium">{{ $employee->name }}</span>
                                <span class="block text-paper/55">{{ $employee->employeeProfile?->designation ?? 'Employee' }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            @endif
            @error('member_ids')
                <p class="mt-2 text-sm text-red-300">{{ $message }}</p>
            @enderror
            @error('member_ids.*')
                <p class="mt-2 text-sm text-red-300">{{ $message }}</p>
            @enderror
        </fieldset>
    </div>
</x-workspace.panel>
