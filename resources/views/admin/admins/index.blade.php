@extends('layouts.workspace', ['title' => 'Administrators'])

@section('content')
    <x-workspace.page-header eyebrow="Company" title="Administrators" description="Administrator accounts, and the employees, projects and tasks each one is responsible for.">
        <x-slot:actions>
            <x-workspace.action :href="route('admin.admins.create')" icon="plus">Add administrator</x-workspace.action>
        </x-slot:actions>
    </x-workspace.page-header>

    <form method="GET" action="{{ route('admin.admins.index') }}" class="mt-10 grid items-end gap-4 border border-paper/10 bg-charcoal p-5 sm:p-6 md:grid-cols-[minmax(0,1fr)_auto]" role="search" aria-label="Search administrators">
        <x-form.input tone="dark" name="search" type="search" label="Search" :value="$search" placeholder="Name or email" maxlength="100" />
        <div class="flex items-center gap-4">
            <x-form.submit variant="primary" class="sm:w-auto">Search</x-form.submit>
            @if ($search !== '')
                <a href="{{ route('admin.admins.index') }}" class="text-sm whitespace-nowrap text-paper/65 underline-offset-4 transition-colors hover:text-paper hover:underline">Clear</a>
            @endif
        </div>
    </form>

    @if ($administrators->isEmpty())
        <x-workspace.empty :title="$search !== '' ? 'No administrators match this search' : 'No administrators yet'" class="mt-8">
            {{ $search !== '' ? 'Try a different name or email address.' : 'Administrators you add will be listed here.' }}
        </x-workspace.empty>
    @else
        <div class="mt-8 overflow-x-auto border border-paper/10">
            <table class="w-full min-w-[56rem] text-left text-sm">
                <caption class="sr-only">Administrators</caption>
                <thead class="border-b border-paper/10 bg-charcoal text-[0.68rem] tracking-[0.18em] text-paper/55 uppercase">
                    <tr>
                        <th scope="col" class="px-4 py-3.5 font-medium">Administrator</th>
                        <th scope="col" class="px-4 py-3.5 text-right font-medium">Employees</th>
                        <th scope="col" class="px-4 py-3.5 text-right font-medium">Projects</th>
                        <th scope="col" class="px-4 py-3.5 text-right font-medium">Tasks assigned</th>
                        <th scope="col" class="px-4 py-3.5 font-medium">Last sign-in</th>
                        <th scope="col" class="px-4 py-3.5 font-medium">Account</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-paper/8">
                    @foreach ($administrators as $administrator)
                        <tr class="align-top transition-colors hover:bg-paper/3">
                            <td class="px-4 py-4">
                                <a href="{{ route('admin.admins.show', $administrator) }}" class="font-medium text-paper transition-colors hover:text-brass">{{ $administrator->name }}</a>
                                <span class="mt-1 block break-all text-paper/55">{{ $administrator->email }}</span>
                            </td>
                            <td class="px-4 py-4 text-right tabular-nums">{{ $administrator->managed_profiles_count }}</td>
                            <td class="px-4 py-4 text-right tabular-nums">{{ $administrator->managed_projects_count }}</td>
                            <td class="px-4 py-4 text-right tabular-nums">{{ $administrator->created_tasks_count }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-paper/75">{{ $administrator->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                            <td class="px-4 py-4">
                                @if ($administrator->is_active)
                                    <span class="text-emerald-200">Active</span>
                                @else
                                    <span class="text-red-200">Deactivated</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-8 text-paper">{{ $administrators->links() }}</div>
    @endif
@endsection
