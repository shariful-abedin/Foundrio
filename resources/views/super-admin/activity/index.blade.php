@extends('layouts.super-admin', ['title' => 'Activity log'])

@section('content')
    <x-super-admin.page-header eyebrow="Governance" title="Activity log" description="The append-only audit trail: who did what, to which record, when and from where. Entries can never be edited or deleted.">
        <x-slot:actions>
            <x-super-admin.button :href="route('super-admin.reports.export', array_filter(['report' => 'activity', 'format' => 'pdf', 'from' => $from, 'to' => $to]))" variant="secondary" icon="download">PDF</x-super-admin.button>
            <x-super-admin.button :href="route('super-admin.reports.export', array_filter(['report' => 'activity', 'format' => 'xlsx', 'from' => $from, 'to' => $to]))" variant="secondary" icon="download">Excel</x-super-admin.button>
        </x-slot:actions>
    </x-super-admin.page-header>

    <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-super-admin.stat label="Entries matching" :value="number_format($entries->total())" icon="clock" />
        <x-super-admin.stat label="Recorded today" :value="number_format($todayCount)" icon="calendar" tone="info" />
        <x-super-admin.stat label="Sensitive operations (30 days)" :value="number_format($sensitiveCount)" icon="lock" tone="accent" :href="route('super-admin.activity.index', ['sensitive' => 1])" />
    </div>

    <x-super-admin.filters class="mt-6" :action="route('super-admin.activity.index')" :search="$search" search-placeholder="Search descriptions" :active="$search !== '' || $userId || $group || $from || $to || $sensitiveOnly">
        <x-super-admin.select name="user" label="Staff member" compact :options="$staff" :selected="$userId" placeholder="Anyone" />
        <x-super-admin.select name="group" label="Area" compact :options="$groups" :selected="$group" placeholder="All areas" />
        <div class="grid gap-1.5"><label for="activity-from" class="sr-only">From</label><input id="activity-from" type="date" name="from" value="{{ $from }}" class="h-10 rounded-xl border border-line-strong bg-white/85 px-3 text-sm focus:border-accent focus:ring-3 focus:ring-accent/15 focus:outline-none"></div>
        <div class="grid gap-1.5"><label for="activity-to" class="sr-only">To</label><input id="activity-to" type="date" name="to" value="{{ $to }}" class="h-10 rounded-xl border border-line-strong bg-white/85 px-3 text-sm focus:border-accent focus:ring-3 focus:ring-accent/15 focus:outline-none"></div>
        <label class="flex h-10 cursor-pointer items-center gap-2 rounded-xl px-2 text-sm text-ink-2">
            <input type="checkbox" name="sensitive" value="1" @checked($sensitiveOnly) class="size-4 accent-[#87652c]">Sensitive only
        </label>
    </x-super-admin.filters>

    <x-super-admin.card class="mt-4" :padded="false">
        @if ($entries->isEmpty())
            <div class="p-6"><x-super-admin.empty title="No entries found" icon="clock">Try another filter or a wider period.</x-super-admin.empty></div>
        @else
            <div class="overflow-x-auto">
                <table class="sa-table">
                    <caption class="sr-only">Audit log entries</caption>
                    <thead>
                        <tr>
                            <th scope="col">When</th>
                            <th scope="col">Who</th>
                            <th scope="col">What</th>
                            <th scope="col">Event</th>
                            <th scope="col">From</th>
                            <th scope="col"><span class="sr-only">Details</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($entries as $entry)
                            <tr>
                                <td class="whitespace-nowrap">
                                    <time datetime="{{ $entry->created_at->toIso8601String() }}" class="block text-ink">{{ $entry->created_at->format('j M Y') }}</time>
                                    <span class="block text-xs text-ink-3 tabular-nums">{{ $entry->created_at->format('H:i:s') }}</span>
                                </td>
                                <td>
                                    @if ($entry->user)
                                        <span class="flex items-center gap-2"><x-super-admin.avatar :user="$entry->user" size="sm" /><span class="min-w-0"><span class="block truncate font-medium">{{ $entry->user->name }}</span><span class="block text-xs text-ink-3">{{ $entry->user->role->label() }}</span></span></span>
                                    @else
                                        <span class="text-ink-3">Visitor / system</span>
                                    @endif
                                </td>
                                <td class="max-w-md"><span class="line-clamp-2">{{ $entry->description }}</span></td>
                                <td>
                                    <x-super-admin.badge :tone="$entry->event->isSensitive() ? 'accent' : ($entry->event->isSecurityEvent() ? 'warning' : 'neutral')" :dot="false">{{ $entry->event->label() }}</x-super-admin.badge>
                                </td>
                                <td class="text-xs text-ink-3 tabular-nums">{{ $entry->ip_address ?? '—' }}</td>
                                <td class="text-right"><x-super-admin.button :href="route('super-admin.activity.show', $entry)" variant="ghost" size="sm">Details</x-super-admin.button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-super-admin.card>

    <div class="mt-6">{{ $entries->links('super-admin.partials.pagination') }}</div>
@endsection
