{{-- Shared by hire and edit. Expects $departments, $designations, $managers and optionally $employee. --}}
@php $profile = $employee?->employeeProfile; @endphp

<x-super-admin.card title="Account" icon="user">
    <div class="grid gap-5 sm:grid-cols-2">
        <x-super-admin.field name="name" label="Full name" :value="$employee?->name" required maxlength="255" autocomplete="off" />
        <x-super-admin.field name="email" type="email" label="Email address" :value="$employee?->email" required maxlength="255" autocomplete="off" />
        @unless ($employee)
            <div class="sm:col-span-2">
                <x-super-admin.field name="password" type="password" label="Temporary password" required maxlength="128" autocomplete="new-password" hint="At least 12 characters with upper- and lower-case letters, a number and a symbol. They must replace it at first sign-in." />
            </div>
        @endunless
    </div>
</x-super-admin.card>

<x-super-admin.card title="Role in the company" icon="building">
    <div class="grid gap-5 sm:grid-cols-2">
        <x-super-admin.select name="designation" label="Designation" :options="$designations" :selected="$profile?->designation" placeholder="Choose a designation" required />
        <x-super-admin.select name="department" label="Department" :options="$departments" :selected="$profile?->department?->value" placeholder="Choose a department" required />
        <x-super-admin.select name="manager_id" label="Administrator" :options="$managers" :selected="$profile?->managed_by" placeholder="No administrator" hint="The administrator who assigns their work." />
        <x-super-admin.field name="joined_on" type="date" label="Joined on" :value="$profile?->joined_on?->toDateString()" :max="now()->toDateString()" />
        <x-super-admin.field name="phone" type="tel" label="Phone" :value="$profile?->phone" maxlength="30" />
        <x-super-admin.field name="address" label="Address" :value="$profile?->address" maxlength="255" />
    </div>
</x-super-admin.card>
