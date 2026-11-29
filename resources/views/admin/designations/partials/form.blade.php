{{-- Shared by add and edit. Expects $departments and optionally $designation and $selectedDepartment. --}}
<x-workspace.panel title="Designation">
    <div class="grid gap-6 md:grid-cols-2">
        <x-form.input
            tone="dark"
            name="name"
            label="Title"
            :value="old('name', $designation?->name)"
            placeholder="e.g. Site Engineer"
            hint="Written the way it should appear on profiles and reports."
            required
            maxlength="100"
            autocomplete="off"
        />
        <x-form.select
            tone="dark"
            name="department"
            label="Department"
            :options="$departments"
            :selected="old('department', $designation?->department?->value ?? ($selectedDepartment ?? null))"
            placeholder="Choose a department"
            hint="Groups the title in the employee form. It does not limit which department an employee is in."
            required
        />
    </div>
</x-workspace.panel>
