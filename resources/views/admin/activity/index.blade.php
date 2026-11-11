@php
    $isFiltered = $search !== '' || $userId !== null || $group !== null;
@endphp

@extends('layouts.workspace', ['title' => 'Activity log'])

@section('content')
    <x-workspace.page-header eyebrow="Company" title="Activity log" description="Every sign-in and every change made by administrators and employees, newest first. Entries cannot be edited or deleted." />

    <form method="GET" action="{{ route('admin.activity.index') }}" class="mt-10 grid items-end gap-4 rounded-xl border border-paper/10 bg-charcoal p-5 shadow-card sm:p-6 md:grid-cols-3 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,1fr)_auto]" role="search" aria-label="Search and filter the activity log">
        <x-form.input tone="dark" name="search" type="search" label="Search" :value="$search" placeholder="What happened" maxlength="100" />
        <x-form.select tone="dark" name="user" label="Staff member" :options="$staff" :selected="$userId" placeholder="Everyone" />
        <x-form.select tone="dark" name="group" label="Area" :options="$groups" :selected="$group" placeholder="All areas" />
        <div class="flex items-center gap-4">
            <x-form.submit variant="primary" class="sm:w-auto">Apply</x-form.submit>
            @if ($isFiltered)
                <a href="{{ route('admin.activity.index') }}" class="text-sm whitespace-nowrap text-paper/65 underline-offset-4 transition-colors hover:text-paper hover:underline">Clear</a>
            @endif
        </div>
    </form>

    @if ($entries->isEmpty())
        <x-workspace.empty :icon="$isFiltered ? 'search' : 'clock'" :title="$isFiltered ? 'No activity matches these filters' : 'No activity recorded yet'" class="mt-8" />
    @else
        <div class="relative mt-8 overflow-x-auto rounded-xl border border-paper/10 bg-charcoal shadow-card">
            <table class="w-full min-w-[56rem] text-left text-sm">
                <caption class="sr-only">Activity log</caption>
                <thead class="border-b border-paper/10 bg-graphite/60 text-[0.68rem] tracking-[0.08em] text-paper/55 uppercase">
                    <tr>
                        <th scope="col" class="px-4 py-3.5 font-medium">When</th>
                        <th scope="col" class="px-4 py-3.5 font-medium">Who</th>
                        <th scope="col" class="px-4 py-3.5 font-medium">What happened</th>
                        <th scope="col" class="px-4 py-3.5 font-medium">Event</th>
                        <th scope="col" class="px-4 py-3.5 font-medium">IP address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-paper/8">
                    @foreach ($entries as $entry)
                        <tr class="align-top transition-colors hover:bg-paper/3">
                            <td class="px-4 py-4 whitespace-nowrap text-paper/75">
                                <time datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->format('j M Y, g:i a') }}</time>
                            </td>
                            <td class="px-4 py-4">
                                {{ $entry->user?->name ?? 'Unknown visitor' }}
                                @if ($entry->user)
                                    <span class="mt-1 block text-xs text-paper/50">{{ $entry->user->role->label() }}</span>
                                @endif
                            </td>
                            <td class="max-w-md px-4 py-4 break-words text-paper/85">{{ $entry->description }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-paper/75" title="{{ $entry->event->value }}">{{ $entry->event->label() }}</td>
                            <td class="px-4 py-4 font-mono text-xs text-paper/60">{{ $entry->ip_address ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-8 text-paper">{{ $entries->links() }}</div>
    @endif
@endsection
