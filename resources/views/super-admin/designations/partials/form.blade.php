{{-- Shared by add and edit. Expects $departments and optionally $designation and $selectedDepartment. --}}
<x-super-admin.card title="Designation" icon="id-badge">
    <div class="grid gap-5 sm:grid-cols-2">
        <x-super-admin.field name="name" label="Title" :value="$designation?->name" required maxlength="100" autocomplete="off" placeholder="e.g. Site Engineer" hint="Written the way it should appear on profiles and reports." />
        <x-super-admin.select name="department" label="Department" :options="$departments" :selected="$designation?->department?->value ?? ($selectedDepartment ?? null)" placeholder="Choose a department" required hint="Groups the title in the employee form. It does not limit which department an employee is in." />
    </div>
</x-super-admin.card>
