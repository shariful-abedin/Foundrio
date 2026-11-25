@extends('layouts.super-admin', ['title' => 'Reports & exports'])

@section('content')
    <x-super-admin.page-header eyebrow="Governance" title="Reports & exports" description="Each report is generated from live data when you download it, as a branded PDF or an Excel workbook. Every export is recorded in the audit log." />

    <div class="mt-8 grid grid-cols-1 gap-4 lg:grid-cols-2">
        @foreach ($reports as $report)
            @php
                $type = $report['type'];
                [$defaultFrom, $defaultTo] = $report['period'];
                $formId = 'export-'.$type->value;
            @endphp
            <x-super-admin.card :title="$type->label()" :description="$type->description()" :icon="$type->icon()" :id="'report-'.$type->value">
                <dl class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach (array_slice($report['preview']->figures, 0, 4) as $figure)
                        <div class="rounded-2xl bg-white/55 p-3 ring-1 ring-white/70">
                            <dt class="truncate text-xs text-ink-3">{{ $figure['label'] }}</dt>
                            <dd class="mt-1 truncate font-display text-base font-semibold tabular-nums" title="{{ $figure['value'] }}">{{ $figure['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
                <p class="mt-3 text-xs text-ink-3">{{ $report['preview']->period }} · {{ collect($report['preview']->tables)->sum(fn ($table) => count($table->rows)) }} rows across {{ count($report['preview']->tables) }} {{ str('table')->plural(count($report['preview']->tables)) }}</p>

                <form method="GET" action="{{ route('super-admin.reports.export', $type) }}" class="mt-5 grid gap-3 border-t border-line pt-5">
                    @if ($type->usesPeriod())
                        <div class="grid grid-cols-2 gap-3">
                            <div class="grid gap-1.5">
                                <label for="{{ $formId }}-from" class="text-sm font-medium text-ink-2">From</label>
                                <input id="{{ $formId }}-from" type="date" name="from" value="{{ $defaultFrom->toDateString() }}" max="{{ now()->toDateString() }}" class="h-10 rounded-xl border border-line-strong bg-white/85 px-3 text-sm focus:border-accent focus:ring-3 focus:ring-accent/15 focus:outline-none">
                            </div>
                            <div class="grid gap-1.5">
                                <label for="{{ $formId }}-to" class="text-sm font-medium text-ink-2">To</label>
                                <input id="{{ $formId }}-to" type="date" name="to" value="{{ $defaultTo->toDateString() }}" class="h-10 rounded-xl border border-line-strong bg-white/85 px-3 text-sm focus:border-accent focus:ring-3 focus:ring-accent/15 focus:outline-none">
                            </div>
                        </div>
                    @endif
                    <div class="flex flex-wrap gap-2">
                        @foreach ($formats as $format)
                            <x-super-admin.button type="submit" name="format" :value="$format->value" :variant="$loop->first ? 'primary' : 'secondary'" icon="download">Download {{ $format->label() }}</x-super-admin.button>
                        @endforeach
                    </div>
                </form>
            </x-super-admin.card>
        @endforeach
    </div>

    <x-super-admin.card class="mt-4" title="Recent exports" description="Who downloaded which report, and when." icon="clock">
        @if ($recentExports->isEmpty())
            <p class="text-sm text-ink-3">No report has been exported yet.</p>
        @else
            <ul class="grid gap-2 sm:grid-cols-2">
                @foreach ($recentExports as $entry)
                    <li class="flex items-center gap-3 rounded-2xl bg-white/50 p-3 ring-1 ring-line">
                        <x-super-admin.icon name="download" class="size-4 shrink-0 text-ink-3" />
                        <span class="min-w-0 text-sm">
                            <span class="block truncate font-medium">{{ $entry->description }}</span>
                            <span class="block text-xs text-ink-3">{{ $entry->user?->name ?? 'Unknown' }} · {{ $entry->created_at->diffForHumans() }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-super-admin.card>
@endsection
