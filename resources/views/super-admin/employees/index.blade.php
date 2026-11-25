@extends('layouts.super-admin', ['title' => 'Employees'])

@section('content')
    <x-super-admin.page-header eyebrow="Organisation" title="Employees" description="Every employee in the company. Hire, transfer, activate or remove accounts and override an administrator’s decisions.">
        <x-slot:actions>
            <x-super-admin.button :href="route('super-admin.employees.create')" icon="plus">Hire employee</x-super-admin.button>
        </x-slot:actions>
    </x-super-admin.page-header>

    <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-super-admin.stat label="Employees" :value="$totals['all']" icon="users" tone="info" />
        <x-super-admin.stat label="Active accounts" :value="$totals['active']" icon="check-circle" tone="success" />
        <x-super-admin.stat label="Without an administrator" :value="$totals['unassigned']" icon="flag" :tone="$totals['unassigned'] > 0 ? 'warning' : 'neutral'" :href="$totals['unassigned'] > 0 ? route('super-admin.employees.index', ['manager' => 'none']) : null" />
    </div>

    <x-super-admin.filters class="mt-6" :action="route('super-admin.employees.index')" :search="$search" search-placeholder="Search by name, email or staff code" :active="$search !== '' || $department || $status || $manager">
        <x-super-admin.select name="department" label="Department" compact :options="$departments" :selected="$department?->value" placeholder="All departments" />
        <x-super-admin.select name="manager" label="Administrator" compact :options="$managers" :selected="$manager" placeholder="Any administrator" />
        <x-super-admin.select name="status" label="Status" compact :options="['active' => 'Active', 'inactive' => 'Inactive', 'blocked' => 'Blocked']" :selected="$status" placeholder="Any status" />
    </x-super-admin.filters>

    <x-super-admin.card class="mt-4" :padded="false">
        @if ($employees->isEmpty())
            <div class="p-6"><x-super-admin.empty title="No employees found" icon="users">Try another search or filter, or hire a new employee.</x-super-admin.empty></div>
        @else
            <div class="overflow-x-auto">
                <table class="sa-table">
                    <caption class="sr-only">Employees</caption>
                    <thead>
                        <tr>
                            <th scope="col">Employee</th>
                            <th scope="col">Department</th>
                            <th scope="col">Administrator</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="num">Open</th>
                            <th scope="col" class="num">Overdue</th>
                            <th scope="col">Completion</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            <tr>
                                <td>
                                    <a href="{{ route('super-admin.employees.show', $employee) }}" class="flex items-center gap-3">
                                        <x-super-admin.avatar :user="$employee" />
                                        <span class="min-w-0">
                                            <span class="block font-semibold text-ink hover:text-accent">{{ $employee->name }}</span>
                                            <span class="block truncate text-xs text-ink-3">{{ $employee->employeeProfile?->employee_code ?? '—' }} · {{ $employee->employeeProfile?->designation ?? 'No profile' }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td class="text-ink-2">{{ $employee->employeeProfile?->department?->label() ?? '—' }}</td>
                                <td class="text-ink-2">{{ $employee->employeeProfile?->manager?->name ?? 'Unassigned' }}</td>
                                <td><x-super-admin.account-state :user="$employee" /></td>
                                <td class="num">{{ $employee->open_tasks_count }}</td>
                                <td @class(['num', 'font-semibold text-danger' => $employee->overdue_tasks_count > 0])>{{ $employee->overdue_tasks_count }}</td>
                                <td class="w-44">
                                    @if ($employee->completionRate() === null)
                                        <span class="text-xs text-ink-3">No tasks yet</span>
                                    @else
                                        <div class="flex items-center gap-2">
                                            <x-super-admin.meter :value="$employee->completionRate()" :label="$employee->name.' completion rate'" tone="success" />
                                            <span class="w-9 text-right text-xs font-semibold tabular-nums">{{ $employee->completionRate() }}%</span>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-super-admin.card>

    <div class="mt-6">{{ $employees->links('super-admin.partials.pagination') }}</div>
@endsection
