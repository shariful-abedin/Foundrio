@extends('layouts.workspace', ['title' => 'Designations'])

@section('content')
    <x-workspace.page-header eyebrow="People" title="Designations" description="The job titles offered when you add or edit an employee. Renaming one updates every employee who holds it.">
        <x-slot:actions>
            <x-workspace.action :href="route('admin.designations.create')" icon="plus">Add designation</x-workspace.action>
        </x-slot:actions>
    </x-workspace.page-header>

    <form method="GET" action="{{ route('admin.designations.index') }}" class="mt-8 grid items-end gap-4 rounded-xl border border-paper/10 bg-charcoal p-5 shadow-card md:grid-cols-[minmax(0,1fr)_auto]" role="search" aria-label="Search designations">
        <x-form.input tone="dark" name="search" type="search" label="Search" :value="$search" placeholder="e.g. Engineer" maxlength="100" />
        <div class="flex items-center gap-4">
            <x-form.submit variant="primary" class="sm:w-auto">Search</x-form.submit>
            @if ($search !== '')
                <a href="{{ route('admin.designations.index') }}" class="text-sm whitespace-nowrap text-paper/65 underline-offset-4 transition-colors hover:text-paper hover:underline">Clear</a>
            @endif
        </div>
    </form>

    @if ($groups->isEmpty())
        <x-workspace.empty :icon="$search !== '' ? 'search' : 'id-badge'" :title="$search !== '' ? 'No designations match this search' : 'No designations yet'" class="mt-8">
            {{ $search !== '' ? 'Try a different word.' : 'Add the job titles your company uses.' }}
        </x-workspace.empty>
    @else
        <p class="mt-8 text-sm text-paper/60">
            @if ($search !== '')
                {{ trans_choice('{1} :count match|[2,*] :count matches', $groups->flatten()->count()) }} of {{ $total }} designations
            @else
                {{ trans_choice('{1} :count designation|[2,*] :count designations', $total) }} in {{ trans_choice('{1} :count department|[2,*] :count departments', $groups->count()) }}
            @endif
        </p>

        <div class="relative mt-3 overflow-x-auto rounded-xl border border-paper/10 bg-charcoal shadow-card">
            <table class="w-full min-w-[34rem] text-left text-sm">
                <caption class="sr-only">Designations by department, with the number of employees who hold each one</caption>
                <thead class="border-b border-paper/10 bg-graphite/60 text-[0.68rem] tracking-[0.08em] text-paper/55 uppercase">
                    <tr>
                        <th scope="col" class="px-4 py-3.5 font-medium">Designation</th>
                        <th scope="col" class="px-4 py-3.5 text-right font-medium">Employees</th>
                        <th scope="col" class="px-4 py-3.5 text-right font-medium"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                @foreach ($groups as $department => $designations)
                    <tbody class="divide-y divide-paper/8 border-t border-paper/10 first-of-type:border-t-0">
                        <tr class="bg-paper/3">
                            <th scope="rowgroup" colspan="3" class="px-4 py-2.5 text-xs font-semibold text-paper/70">
                                {{ $department }}
                                <span class="ml-1 font-normal text-paper/50">· {{ $designations->count() }}</span>
                            </th>
                        </tr>
                        @foreach ($designations as $designation)
                            <tr class="transition-colors hover:bg-paper/3">
                                <td class="px-4 py-2 font-medium text-paper">{{ $designation->name }}</td>
                                <td class="px-4 py-2 text-right text-paper/75 tabular-nums">
                                    @if ($designation->employee_profiles_count > 0)
                                        {{ $designation->employee_profiles_count }}
                                    @else
                                        <span class="text-paper/40">None</span>
                                    @endif
                                </td>
                                <td class="px-4 py-1.5 text-right">
                                    <a href="{{ route('admin.designations.edit', $designation) }}" class="inline-flex min-h-8 items-center gap-2 rounded-lg px-3 text-sm font-semibold text-paper/80 transition-colors hover:bg-paper/5 hover:text-paper">
                                        <x-icon name="edit" class="size-4 text-brass" />
                                        Edit<span class="sr-only"> {{ $designation->name }}</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>
    @endif
@endsection
