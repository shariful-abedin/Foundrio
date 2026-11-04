@php
    $isFiltered = $search !== '' || $department !== null || $status !== null || $managerId !== null;
    $isSuperAdmin = auth()->user()->isSuperAdmin();
@endphp

@extends('layouts.workspace', ['title' => 'Employees'])

@section('content')
    <x-workspace.page-header
        eyebrow="Administration"
        :title="$isSuperAdmin ? 'Employees' : 'My employees'"
        :description="$isSuperAdmin ? 'Every employee account, with their workload and performance.' : 'The employees you manage, with their workload and performance.'"
    >
        <x-slot:actions>
            <x-workspace.action :href="route('admin.employees.create')" icon="plus">Add employee</x-workspace.action>
        </x-slot:actions>
    </x-workspace.page-header>

    <form method="GET" action="{{ route('admin.employees.index') }}" @class(['mt-10 grid items-end gap-4 border border-paper/10 bg-charcoal p-5 sm:p-6 md:grid-cols-2', 'xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto]' => $isSuperAdmin, 'xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_auto]' => ! $isSuperAdmin]) role="search" aria-label="Search and filter employees">
        <x-form.input tone="dark" name="search" type="search" label="Search" :value="$search" placeholder="Name, email or staff code" maxlength="100" />
        <x-form.select tone="dark" name="department" label="Department" :options="$departments" :selected="$department?->value" placeholder="All departments" />
        <x-form.select tone="dark" name="status" label="Account" :options="['active' => 'Active', 'inactive' => 'Deactivated']" :selected="$status" placeholder="All accounts" />
        @if ($isSuperAdmin)
            <x-form.select tone="dark" name="manager" label="Managed by" :options="$managers" :selected="$managerId" placeholder="Any administrator" />
        @endif
        <div class="flex items-center gap-4">
            <x-form.submit variant="primary" class="sm:w-auto">Apply</x-form.submit>
            @if ($isFiltered)
                <a href="{{ route('admin.employees.index') }}" class="text-sm whitespace-nowrap text-paper/65 underline-offset-4 transition-colors hover:text-paper hover:underline">Clear filters</a>
            @endif
        </div>
    </form>

    @if ($employees->isEmpty())
        <x-workspace.empty :title="$isFiltered ? 'No employees match these filters' : 'No employees yet'" class="mt-8">
            {{ $isFiltered ? 'Try a different search term, or clear the filters.' : 'Employees you add will be listed here.' }}
        </x-workspace.empty>
    @else
        <p class="mt-8 text-sm text-paper/60" role="status">{{ trans_choice('{1} :count employee|[2,*] :count employees', $employees->total()) }}</p>

        <div class="mt-4 overflow-x-auto border border-paper/10">
            <table class="w-full min-w-[64rem] text-left text-sm">
                <caption class="sr-only">Employees</caption>
                <thead class="border-b border-paper/10 bg-charcoal text-[0.68rem] tracking-[0.18em] text-paper/55 uppercase">
                    <tr>
                        <th scope="col" class="px-4 py-3.5 font-medium">Employee</th>
                        <th scope="col" class="px-4 py-3.5 font-medium">Role &amp; department</th>
                        @if ($isSuperAdmin)
                            <th scope="col" class="px-4 py-3.5 font-medium">Managed by</th>
                        @endif
                        <th scope="col" class="px-4 py-3.5 text-right font-medium">Assigned</th>
                        <th scope="col" class="px-4 py-3.5 text-right font-medium">Completed</th>
                        <th scope="col" class="px-4 py-3.5 text-right font-medium">Pending</th>
                        <th scope="col" class="px-4 py-3.5 text-right font-medium">Overdue</th>
                        <th scope="col" class="px-4 py-3.5 font-medium">Account</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-paper/8">
                    @foreach ($employees as $employee)
                        <tr class="align-top transition-colors hover:bg-paper/3">
                            <td class="px-4 py-4">
                                <a href="{{ route('admin.employees.show', $employee) }}" class="font-medium text-paper transition-colors hover:text-brass">{{ $employee->name }}</a>
                                <span class="mt-1 block break-all text-paper/55">{{ $employee->email }}</span>
                                <span class="mt-1 block whitespace-nowrap text-paper/55">{{ $employee->employeeProfile?->phone ?? 'No phone' }}</span>
                                <span class="mt-1 block font-display text-xs text-paper/45">{{ $employee->employeeProfile?->employee_code }}</span>
                            </td>
                            <td class="px-4 py-4 text-paper/75">
                                {{ $employee->employeeProfile?->designation ?? '—' }}
                                <span class="mt-1 block text-paper/55">{{ $employee->employeeProfile?->department?->label() }}</span>
                            </td>
                            @if ($isSuperAdmin)
                                <td class="px-4 py-4 text-paper/75">{{ $employee->employeeProfile?->manager?->name ?? 'Unassigned' }}</td>
                            @endif
                            <td class="px-4 py-4 text-right tabular-nums">{{ $employee->assigned_tasks_count }}</td>
                            <td class="px-4 py-4 text-right tabular-nums">{{ $employee->done_tasks_count }}</td>
                            <td class="px-4 py-4 text-right tabular-nums">{{ $employee->open_tasks_count }}</td>
                            <td @class(['px-4 py-4 text-right tabular-nums', 'font-semibold text-red-300' => $employee->overdue_tasks_count > 0])>{{ $employee->overdue_tasks_count }}</td>
                            <td class="px-4 py-4">
                                @if ($employee->is_active)
                                    <span class="text-emerald-200">Active</span>
                                @else
                                    <span class="text-red-200">Deactivated</span>
                                @endif

                                @can('updateEmployee', $employee)
                                    <div class="mt-1 flex flex-col items-start whitespace-nowrap">
                                        <a href="{{ route('admin.employees.edit', $employee) }}" class="inline-flex min-h-11 items-center text-xs font-medium tracking-[0.14em] text-paper/60 uppercase transition-colors hover:text-brass">
                                            Edit<span class="sr-only">&nbsp;{{ $employee->name }}</span>
                                        </a>
                                        <form method="POST" action="{{ route('admin.employees.status', $employee) }}" data-submit-state>
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_active" value="{{ $employee->is_active ? '0' : '1' }}">
                                            <button
                                                type="submit"
                                                data-submit-button
                                                data-busy-label="{{ $employee->is_active ? 'Deactivating…' : 'Activating…' }}"
                                                @class([
                                                    'inline-flex min-h-11 cursor-pointer items-center text-xs font-medium tracking-[0.14em] uppercase transition-colors disabled:cursor-wait',
                                                    'text-paper/60 hover:text-red-200' => $employee->is_active,
                                                    'text-emerald-200 hover:text-paper' => ! $employee->is_active,
                                                ])
                                            >
                                                <span data-submit-label>{{ $employee->is_active ? 'Deactivate' : 'Activate' }}</span><span class="sr-only">&nbsp;{{ $employee->name }}</span>
                                            </button>
                                        </form>
                                    </div>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-8 text-paper">{{ $employees->links() }}</div>
    @endif
@endsection
