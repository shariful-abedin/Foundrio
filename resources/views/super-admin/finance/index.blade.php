@extends('layouts.super-admin', ['title' => 'Finance'])
@use('Illuminate\Support\Number')

@php
    $money = fn ($amount): string => 'BDT '.Number::format((float) $amount, 0);
    $net = (float) $summary['net'];
@endphp

@section('content')
    <x-super-admin.page-header eyebrow="Operations" title="Finance" :description="'Company finances for '.$from->format('j M Y').' – '.$to->format('j M Y').'. Budgets come from projects; payments and spending from the ledger.'">
        <x-slot:actions>
            <x-super-admin.button :href="route('super-admin.reports.export', ['report' => 'financial', 'format' => 'pdf', 'from' => $from->toDateString(), 'to' => $to->toDateString()])" variant="secondary" icon="download">PDF</x-super-admin.button>
            <x-super-admin.button :href="route('super-admin.reports.export', ['report' => 'financial', 'format' => 'xlsx', 'from' => $from->toDateString(), 'to' => $to->toDateString()])" variant="secondary" icon="download">Excel</x-super-admin.button>
            <x-super-admin.button :href="route('super-admin.finance.transactions.index')" variant="secondary" icon="wallet">Ledger</x-super-admin.button>
            <x-super-admin.button :href="route('super-admin.finance.transactions.create')" icon="plus">Record entry</x-super-admin.button>
        </x-slot:actions>
    </x-super-admin.page-header>

    <form method="GET" action="{{ route('super-admin.finance.index') }}" class="glass mt-6 flex flex-col gap-3 rounded-2xl p-3 sm:flex-row sm:items-end">
        <x-super-admin.field name="from" type="date" label="From" :value="$from->toDateString()" />
        <x-super-admin.field name="to" type="date" label="To" :value="$to->toDateString()" />
        <x-super-admin.button type="submit" variant="secondary" icon="filter" class="sm:mb-px">Apply period</x-super-admin.button>
        <div class="flex flex-wrap gap-1.5 sm:ml-auto">
            @foreach (['This year' => [now()->startOfYear(), now()], 'Last 12 months' => [now()->subMonths(11)->startOfMonth(), now()], 'This month' => [now()->startOfMonth(), now()]] as $label => [$start, $end])
                <a href="{{ route('super-admin.finance.index', ['from' => $start->toDateString(), 'to' => $end->toDateString()]) }}" class="inline-flex h-10 items-center rounded-xl px-3 text-sm font-medium text-ink-2 transition hover:bg-white/70 hover:text-ink">{{ $label }}</a>
            @endforeach
        </div>
    </form>

    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-super-admin.stat label="Revenue in period" :value="$money($summary['revenue'])" :hint="'All time '.$money($allTime['revenue'])" icon="trending-up" tone="success" />
        <x-super-admin.stat label="Expenses in period" :value="$money($summary['expenses'])" :hint="'All time '.$money($allTime['expenses'])" icon="trending-down" tone="warning" />
        <x-super-admin.stat label="Net result" :value="$money($net)" :hint="$net >= 0 ? 'Surplus for the period' : 'Deficit for the period'" icon="wallet" :tone="$net >= 0 ? 'success' : 'danger'" />
        <x-super-admin.stat label="Ledger entries" :value="Number::format($summary['transactions'])" hint="Recorded in the period" icon="tasks" />
    </div>

    <x-super-admin.card class="mt-4" title="Monthly results" description="Revenue against expenses for each month of the period." icon="chart">
        <x-super-admin.trend-chart
            :series="[['key' => 'revenue', 'label' => 'Revenue', 'color' => 1], ['key' => 'expenses', 'label' => 'Expenses', 'color' => 2]]"
            :rows="$monthly->all()"
            caption="Revenue and expenses per month"
        />
    </x-super-admin.card>

    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
        <x-super-admin.card title="Revenue by category" icon="trending-up">
            @if ($revenueByCategory->isEmpty())
                <x-super-admin.empty title="No revenue in this period" icon="wallet" />
            @else
                <x-super-admin.bar-list caption="Revenue by category" :items="$revenueByCategory->map(fn ($row) => ['label' => $row['category']->label(), 'value' => $row['total'], 'display' => $money($row['total'])])->all()" />
            @endif
        </x-super-admin.card>
        <x-super-admin.card title="Expenses by category" icon="trending-down">
            @if ($expensesByCategory->isEmpty())
                <x-super-admin.empty title="No expenses in this period" icon="wallet" />
            @else
                <x-super-admin.bar-list caption="Expenses by category" tone="series-2" :items="$expensesByCategory->map(fn ($row) => ['label' => $row['category']->label(), 'value' => $row['total'], 'display' => $money($row['total'])])->all()" />
            @endif
        </x-super-admin.card>
    </div>

    <x-super-admin.card class="mt-4" id="budgets" title="Project budgets" description="All time: the approved budget against payments received and money spent. Projects over budget come first." icon="folder" :padded="false">
        @if ($budgets->isEmpty())
            <div class="p-6"><x-super-admin.empty title="No projects yet" icon="folder" /></div>
        @else
            <div class="overflow-x-auto">
                <table class="sa-table">
                    <caption class="sr-only">Project budgets, payments and spending</caption>
                    <thead>
                        <tr>
                            <th scope="col">Project</th>
                            <th scope="col">Administrator</th>
                            <th scope="col" class="num">Budget</th>
                            <th scope="col" class="num">Payments received</th>
                            <th scope="col" class="num">Spent</th>
                            <th scope="col">Budget used</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($budgets as $row)
                            <tr>
                                <td><a href="{{ route('super-admin.projects.show', $row['project']) }}" class="font-semibold hover:text-accent">{{ $row['project']->name }}</a><span class="block text-xs text-ink-3">{{ $row['project']->reference() }} · {{ $row['project']->status->label() }}</span></td>
                                <td class="text-ink-2">{{ $row['project']->manager?->name ?? 'Unassigned' }}</td>
                                <td class="num">{{ $row['budget'] === null ? '—' : $money($row['budget']) }}</td>
                                <td class="num">{{ $money($row['revenue']) }}</td>
                                <td class="num">{{ $money($row['expenses']) }}</td>
                                <td class="w-48">
                                    @if ($row['utilization'] === null)
                                        <span class="text-xs text-ink-3">No budget set</span>
                                    @else
                                        <div class="flex items-center gap-2">
                                            <x-super-admin.meter :value="$row['utilization']" :label="$row['project']->name.' budget used'" tone="auto" />
                                            <span @class(['w-12 text-right text-xs font-semibold tabular-nums', 'text-danger' => $row['over_budget']])>{{ $row['utilization'] }}%</span>
                                        </div>
                                        @if ($row['over_budget'])
                                            <span class="mt-1 block text-xs font-semibold text-danger">Over budget</span>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-super-admin.card>
@endsection
