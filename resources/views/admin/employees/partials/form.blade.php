{{-- Fields shared by the create and edit employee forms. $employee is null when creating. --}}
@php
    $profile = $employee?->employeeProfile;
@endphp

<x-workspace.panel title="Account">
    <div class="grid gap-6 md:grid-cols-2">
        <x-form.input tone="dark" name="name" label="Full name" :value="old('name', $employee?->name)" required maxlength="255" autocomplete="off" />
        <x-form.input tone="dark" name="email" type="email" label="Email address (used to sign in)" :value="old('email', $employee?->email)" required maxlength="255" autocomplete="off" autocapitalize="none" spellcheck="false" />

        @if ($employee === null)
            <x-form.input
                tone="dark"
                name="password"
                type="password"
                label="Temporary password"
                hint="At least 12 characters with upper- and lower-case letters, a number and a symbol. The employee must replace it when they first sign in."
                required
                maxlength="128"
                autocomplete="new-password"
            />
            <x-form.input tone="dark" name="password_confirmation" type="password" label="Confirm temporary password" required maxlength="128" autocomplete="new-password" />
        @endif
    </div>
</x-workspace.panel>

<x-workspace.panel title="Staff details">
    <div class="grid gap-6 md:grid-cols-2">
        <x-form.select tone="dark" name="designation" label="Designation" :options="$designations" :selected="old('designation', $profile?->designation)" placeholder="Choose a designation" required />
        <x-form.select tone="dark" name="department" label="Department" :options="$departments" :selected="old('department', $profile?->department?->value)" placeholder="Choose a department" required />
        <x-form.input tone="dark" name="phone" type="tel" label="Phone" :value="old('phone', $profile?->phone)" maxlength="30" autocomplete="off" />
        <x-form.input tone="dark" name="joined_on" type="date" label="Joined on" :value="old('joined_on', $profile?->joined_on?->toDateString())" max="{{ now()->toDateString() }}" />
        <div class="md:col-span-2">
            <x-form.input tone="dark" name="address" label="Address" :value="old('address', $profile?->address)" maxlength="255" />
        </div>

        @if ($managers !== [])
            <x-form.select
                tone="dark"
                name="manager_id"
                label="Managing administrator"
                :options="$managers"
                :selected="old('manager_id', $profile?->managed_by)"
                placeholder="Not assigned to an administrator"
                hint="The administrator who assigns this employee's work and monitors their progress."
            />
        @endif
    </div>
</x-workspace.panel>
