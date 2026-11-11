@use('Illuminate\Support\Number')

@php
    $money = fn (string|float $amount): string => Number::currency((float) $amount, 'BDT');
    $isFiltered = $search !== '' || $type !== null || $category !== null || $from !== null || $to !== null;
    $isInDeficit = (float) $summary['balance'] < 0;
@endphp

@extends('layouts.workspace', ['title' => 'Finance'])

@section('content')
    <x-workspace.page-header eyebrow="Company" title="Finance" description="Revenue and expense records. The company balance is total revenue minus total expenses, calculated from every recorded entry.">
        <x-slot:actions>
            <x-workspace.action :href="route('admin.finance.create', ['type' => 'expense'])" icon="plus" variant="outline">Add expense</x-workspace.action>
            <x-workspace.action :href="route('admin.finance.create', ['type' => 'revenue'])" icon="plus">Add revenue</x-workspace.action>
        </x-slot:actions>
    </x-workspace.page-header>

    <ul class="mt-10 grid gap-4 sm:grid-cols-3">
        <li><x-workspace.stat label="Total revenue" :value="$money($summary['revenue'])" icon="wallet" :href="route('admin.finance.index', ['type' => 'revenue'])" /></li>
        <li><x-workspace.stat label="Total expenses" :value="$money($summary['expenses'])" icon="wallet" :href="route('admin.finance.index', ['type' => 'expense'])" /></li>
        <li><x-workspace.stat label="Company balance" :value="$money($summary['balance'])" :note="$isInDeficit ? 'Expenses exceed revenue' : 'Revenue minus expenses'" icon="chart" :alert="$isInDeficit" /></li>
    </ul>

    <x-workspace.panel title="Last six months" class="mt-8">
        <x-chart.columns
            caption="Revenue and expenses per month for the last six months"
            :currency="true"
            :series="[
                ['key' => 'revenue', 'label' => 'Revenue', 'class' => 'fill-series-1'],
                ['key' => 'expenses', 'label' => 'Expenses', 'class' => 'fill-series-2'],
            ]"
            :rows="$monthlyFinancials->all()"
        />
    </x-workspace.panel>

    <section class="mt-14" aria-labelledby="history-title">
        <h2 id="history-title" class="font-display text-xl font-semibold tracking-tight">Transaction history</h2>

        <form method="GET" action="{{ route('admin.finance.index') }}" class="mt-6 grid items-end gap-4 rounded-xl border border-paper/10 bg-charcoal p-5 shadow-card sm:p-6 md:grid-cols-3 2xl:grid-cols-[minmax(0,1.5fr)_repeat(4,minmax(0,1fr))_auto]" role="search" aria-label="Search and filter transactions">
            <x-form.input tone="dark" name="search" type="search" label="Search" :value="$search" placeholder="Description" maxlength="100" />
            <x-form.select tone="dark" name="type" label="Type" :options="$types" :selected="$type?->value" placeholder="All types" />
            <x-form.select tone="dark" name="category" label="Category" :options="$categories" :selected="$category?->value" placeholder="All categories" />
            <x-form.input tone="dark" name="from" type="date" label="From" :value="$from" />
            <x-form.input tone="dark" name="to" type="date" label="To" :value="$to" />
            <div class="flex items-center gap-4">
                <x-form.submit variant="primary" class="sm:w-auto">Apply</x-form.submit>
                @if ($isFiltered)
                    <a href="{{ route('admin.finance.index') }}" class="text-sm whitespace-nowrap text-paper/65 underline-offset-4 transition-colors hover:text-paper hover:underline">Clear</a>
                @endif
            </div>
        </form>

        @if ($transactions->isEmpty())
            <x-workspace.empty :icon="$isFiltered ? 'search' : 'wallet'" :title="$isFiltered ? 'No transactions match these filters' : 'No transactions recorded yet'" class="mt-8">
                {{ $isFiltered ? 'Try a different search term, or clear the filters.' : 'Revenue and expense records you add will be listed here.' }}
            </x-workspace.empty>
        @else
            <div class="relative mt-8 overflow-x-auto rounded-xl border border-paper/10 bg-charcoal shadow-card">
                <table class="w-full min-w-[64rem] text-left text-sm">
                    <caption class="sr-only">Transaction history</caption>
                    <thead class="border-b border-paper/10 bg-graphite/60 text-[0.68rem] tracking-[0.08em] text-paper/55 uppercase">
                        <tr>
                            <th scope="col" class="px-4 py-3.5 font-medium">Date</th>
                            <th scope="col" class="px-4 py-3.5 font-medium">Description</th>
                            <th scope="col" class="px-4 py-3.5 font-medium">Category</th>
                            <th scope="col" class="px-4 py-3.5 font-medium">Type</th>
                            <th scope="col" class="px-4 py-3.5 text-right font-medium">Amount</th>
                            <th scope="col" class="px-4 py-3.5 font-medium">Recorded by</th>
                            <th scope="col" class="px-4 py-3.5 font-medium"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-paper/8">
                        @foreach ($transactions as $transaction)
                            <tr class="align-top transition-colors hover:bg-paper/3">
                                <td class="px-4 py-4 whitespace-nowrap text-paper/75">
                                    <time datetime="{{ $transaction->transaction_date->toDateString() }}">{{ $transaction->transaction_date->format('j M Y') }}</time>
                                    <span class="mt-1 block font-display text-xs text-paper/55">{{ $transaction->reference() }}</span>
                                </td>
                                <td class="max-w-80 px-4 py-4">
                                    <span class="break-words">{{ $transaction->description }}</span>
                                    @if ($transaction->project)
                                        <span class="mt-1 block text-paper/55">{{ $transaction->project->name }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-paper/75">{{ $transaction->category->label() }}</td>
                                <td class="px-4 py-4"><x-admin.status-badge :status="$transaction->type" /></td>
                                <td class="px-4 py-4 text-right font-medium whitespace-nowrap tabular-nums">{{ $transaction->type === \App\Enums\TransactionType::Expense ? '−' : '+' }}{{ $money($transaction->amount) }}</td>
                                <td class="px-4 py-4 text-paper/75">
                                    {{ $transaction->creator->name }}
                                    <span class="mt-1 block text-xs text-paper/55">{{ $transaction->created_at->format('j M Y, g:i a') }}</span>
                                </td>
                                <td class="px-4 py-4 text-right">
                                    {{-- Opens in the row rather than floating: the table's scroll container would clip a popover. --}}
                                    <details class="inline-block text-left">
                                        <summary class="inline-flex min-h-11 cursor-pointer list-none items-center text-sm font-medium text-paper/70 transition-colors hover:text-red-200">Void<span class="sr-only">&nbsp;entry {{ $transaction->reference() }}</span></summary>
                                        <form method="POST" action="{{ route('admin.finance.destroy', $transaction) }}" class="mb-2 grid w-64 gap-3 rounded-md border border-red-400/30 bg-graphite p-4" data-submit-state>
                                            @csrf
                                            @method('DELETE')
                                            <label class="flex cursor-pointer items-start gap-2 text-sm text-paper/85">
                                                <input type="checkbox" name="confirm_deletion" value="1" class="mt-0.5 size-4 shrink-0 cursor-pointer accent-red-500" required>
                                                Void entry {{ $transaction->reference() }}
                                            </label>
                                            <x-form.submit variant="danger" busy-label="Voiding…" class="min-h-11">Void entry</x-form.submit>
                                        </form>
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-8 text-paper">{{ $transactions->links() }}</div>
        @endif
    </section>
@endsection
