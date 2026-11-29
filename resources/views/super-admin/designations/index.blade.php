@extends('layouts.super-admin', ['title' => 'Designations'])

@section('content')
    <x-super-admin.page-header title="Designations">
        <x-slot:actions>
            <x-super-admin.button :href="route('super-admin.designations.create')" icon="plus">Add designation</x-super-admin.button>
        </x-slot:actions>
    </x-super-admin.page-header>

    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
        <x-super-admin.stat label="Designations" :value="$totals['all']" hint="Offered in the employee forms" icon="id-badge" tone="accent" />
        <x-super-admin.stat label="Held by employees" :value="$totals['in_use']" :hint="($totals['all'] - $totals['in_use']).' not used yet'" icon="users" tone="info" />
        <x-super-admin.stat label="Departments" :value="$totals['departments']" hint="Each designation is listed under one" icon="building" tone="success" />
    </div>

    <x-super-admin.filters class="mt-3" :action="route('super-admin.designations.index')" :search="$search" search-placeholder="Search designations" :active="$search !== '' || $department">
        <x-super-admin.select name="department" label="Department" compact :options="$departments" :selected="$department" placeholder="All departments" />
    </x-super-admin.filters>

    <x-super-admin.card class="mt-4" :padded="false">
        @if ($groups->isEmpty())
            <div class="p-4">
                <x-super-admin.empty title="No designations found" icon="id-badge">
                    @if ($search !== '' || $department)
                        Try another search or department.
                    @else
                        <a href="{{ route('super-admin.designations.create') }}" class="font-semibold text-accent hover:underline">Add the first designation</a>.
                    @endif
                </x-super-admin.empty>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="sa-table">
                    <caption class="sr-only">Designations by department, with the number of employees who hold each one</caption>
                    <thead>
                        <tr>
                            <th scope="col">Designation</th>
                            <th scope="col" class="num">Employees</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    @foreach ($groups as $departmentLabel => $designations)
                        <tbody>
                            <tr class="bg-ink/[0.025]">
                                <th scope="rowgroup" colspan="3" class="!px-4 !py-2 !text-left text-xs font-semibold text-ink-2">
                                    {{ $departmentLabel }} <span class="font-normal text-ink-3">· {{ $designations->count() }}</span>
                                </th>
                            </tr>
                            @foreach ($designations as $designation)
                                <tr>
                                    <td class="font-medium text-ink">{{ $designation->name }}</td>
                                    <td class="num">
                                        @if ($designation->employee_profiles_count > 0)
                                            {{ $designation->employee_profiles_count }}
                                        @else
                                            <span class="text-ink-3">None</span>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        <x-super-admin.button :href="route('super-admin.designations.edit', $designation)" variant="ghost" size="sm">Edit<span class="sr-only"> {{ $designation->name }}</span></x-super-admin.button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            </div>
        @endif
    </x-super-admin.card>
@endsection
