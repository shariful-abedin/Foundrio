@php
    $isFiltered = $search !== '' || $status !== null || $projectType !== null;
@endphp

@extends('layouts.workspace', ['title' => 'Project inquiries'])

@section('content')
    <x-workspace.page-header eyebrow="Administration" title="Project inquiries" description="Newest submissions first. Open an inquiry to read the full brief, update its status or delete it." />

    <form method="GET" action="{{ route('admin.inquiries.index') }}" class="mt-10 grid items-end gap-4 rounded-xl border border-paper/10 bg-charcoal p-5 shadow-card sm:p-6 md:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_auto]" role="search" aria-label="Search and filter project inquiries">
        <x-form.input
            tone="dark"
            name="search"
            type="search"
            label="Search"
            :value="$search"
            placeholder="Client name, email, project title or ID (#0042)"
            maxlength="100"
        />

        <x-form.select
            tone="dark"
            name="status"
            label="Status"
            :options="$statuses"
            :selected="$status?->value"
            placeholder="All statuses"
        />

        <x-form.select
            tone="dark"
            name="type"
            label="Project type"
            :options="$projectTypes"
            :selected="$projectType?->value"
            placeholder="All project types"
        />

        <div class="flex items-center gap-4 md:col-span-2 xl:col-span-1">
            <x-form.submit variant="primary" class="sm:w-auto">Apply</x-form.submit>
            @if ($isFiltered)
                <a href="{{ route('admin.inquiries.index') }}" class="text-sm whitespace-nowrap text-paper/65 underline-offset-4 transition-colors hover:text-paper hover:underline">Clear filters</a>
            @endif
        </div>
    </form>

    @if ($inquiries->isEmpty())
        <x-workspace.empty :title="$isFiltered ? 'No inquiries match these filters' : 'No project inquiries yet'" :icon="$isFiltered ? 'search' : 'consult'" class="mt-8">
            {{ $isFiltered ? 'Try a different search term, or clear the filters to see every inquiry.' : 'Submissions from the public “Start a project” form will be listed here automatically.' }}
        </x-workspace.empty>
    @else
        <p class="mt-8 text-sm text-paper/60" role="status">
            @if ($isFiltered)
                {{ trans_choice('{1} :count inquiry matches the filters|[2,*] :count inquiries match the filters', $inquiries->total()) }}
            @else
                {{ trans_choice('{1} :count inquiry|[2,*] :count inquiries', $inquiries->total()) }}
            @endif
        </p>

        <x-admin.inquiry-table :inquiries="$inquiries" class="mt-4" />

        <div class="mt-8 text-paper">
            {{ $inquiries->links() }}
        </div>
    @endif
@endsection
