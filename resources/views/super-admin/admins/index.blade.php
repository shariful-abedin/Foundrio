@extends('layouts.super-admin', ['title' => 'Administrators'])

@section('content')
    <x-super-admin.page-header eyebrow="Organisation" title="Administrators" description="Create, edit, disable and delete administrator accounts, reset their passwords and see what each one manages. Super Admin accounts are never managed here.">
        <x-slot:actions>
            <x-super-admin.button :href="route('super-admin.admins.create')" icon="plus">Add administrator</x-super-admin.button>
        </x-slot:actions>
    </x-super-admin.page-header>

    <div class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-super-admin.stat label="All administrators" :value="$totals['all']" icon="shield" tone="accent" />
        <x-super-admin.stat label="Active" :value="$totals['active']" icon="check-circle" tone="success" />
        <x-super-admin.stat label="Disabled" :value="$totals['disabled']" icon="x-circle" />
        <x-super-admin.stat label="Blocked" :value="$totals['blocked']" icon="lock" :tone="$totals['blocked'] > 0 ? 'danger' : 'neutral'" />
    </div>

    <x-super-admin.filters class="mt-6" :action="route('super-admin.admins.index')" :search="$search" search-placeholder="Search by name or email" :active="$search !== '' || $status">
        <x-super-admin.select name="status" label="Status" compact :options="['active' => 'Active', 'disabled' => 'Disabled', 'blocked' => 'Blocked']" :selected="$status" placeholder="Any status" />
    </x-super-admin.filters>

    <x-super-admin.card class="mt-4" :padded="false">
        @if ($administrators->isEmpty())
            <div class="p-6">
                <x-super-admin.empty title="No administrators found" icon="shield">
                    @if ($search !== '' || $status)
                        Try another search or filter.
                    @else
                        <a href="{{ route('super-admin.admins.create') }}" class="font-semibold text-accent hover:underline">Add the first administrator</a>.
                    @endif
                </x-super-admin.empty>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="sa-table">
                    <caption class="sr-only">Administrator accounts</caption>
                    <thead>
                        <tr>
                            <th scope="col">Administrator</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="num">Employees</th>
                            <th scope="col" class="num">Projects</th>
                            <th scope="col" class="num">Tasks created</th>
                            <th scope="col">Last sign-in</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($administrators as $administrator)
                            <tr>
                                <td>
                                    <a href="{{ route('super-admin.admins.show', $administrator) }}" class="flex items-center gap-3">
                                        <x-super-admin.avatar :user="$administrator" />
                                        <span class="min-w-0">
                                            <span class="block font-semibold text-ink hover:text-accent">{{ $administrator->name }}</span>
                                            <span class="block truncate text-xs text-ink-3">{{ $administrator->email }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td><x-super-admin.account-state :user="$administrator" /></td>
                                <td class="num">{{ $administrator->managed_profiles_count }}</td>
                                <td class="num">{{ $administrator->managed_projects_count }}</td>
                                <td class="num">{{ $administrator->created_tasks_count }}</td>
                                <td class="text-ink-2">{{ $administrator->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                                <td class="text-right">
                                    <x-super-admin.button :href="route('super-admin.admins.show', $administrator)" variant="ghost" size="sm">Manage</x-super-admin.button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-super-admin.card>

    <div class="mt-6">{{ $administrators->links('super-admin.partials.pagination') }}</div>
@endsection
