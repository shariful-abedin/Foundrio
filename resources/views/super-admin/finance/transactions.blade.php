@extends('layouts.super-admin', ['title' => 'Ledger'])
@use('Illuminate\Support\Number')

@section('content')
    <a href="{{ route('super-admin.finance.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-3 transition hover:text-ink">
        <x-icon name="arrow-left" class="size-4" />Finance
    </a>

    <x-super-admin.page-header class="mt-4" eyebrow="Finance" title="Ledger" description="Every payment received and every expense, newest first. Entries are voided, never erased, so the audit trail stays complete.">
        <x-slot:actions>
            <x-super-admin.button :href="route('super-admin.finance.transactions.create', ['type' => 'revenue'])" variant="secondary" icon="plus">Record payment</x-super-admin.button>
            <x-super-admin.button :href="route('super-admin.finance.transactions.create', ['type' => 'expense'])" icon="plus">Record expense</x-super-admin.button>
        </x-slot:actions>
    </x-super-admin.page-header>

    <x-super-admin.filters class="mt-6" :action="route('super-admin.finance.transactions.index')" :search="$search" search-placeholder="Search descriptions" :active="$search !== '' || $type || $category || $projectId || $from || $to">
        <x-super-admin.select name="type" label="Type" compact :options="$types" :selected="$type?->value" placeholder="Any type" />
        <x-super-admin.select name="category" label="Category" compact :options="$categories" :selected="$category?->value" placeholder="Any category" />
        <x-super-admin.select name="project" label="Project" compact :options="$projects" :selected="$projectId" placeholder="Any project" />
        <div class="grid gap-1.5"><label for="ledger-from" class="sr-only">From</label><input id="ledger-from" type="date" name="from" value="{{ $from }}" class="h-10 rounded-xl border border-line-strong bg-white/85 px-3 text-sm focus:border-accent focus:ring-3 focus:ring-accent/15 focus:outline-none"></div>
        <div class="grid gap-1.5"><label for="ledger-to" class="sr-only">To</label><input id="ledger-to" type="date" name="to" value="{{ $to }}" class="h-10 rounded-xl border border-line-strong bg-white/85 px-3 text-sm focus:border-accent focus:ring-3 focus:ring-accent/15 focus:outline-none"></div>
    </x-super-admin.filters>

    <x-super-admin.card class="mt-4" :padded="false">
        @if ($transactions->isEmpty())
            <div class="p-6"><x-super-admin.empty title="No ledger entries found" icon="wallet">Record a payment or an expense to start the ledger.</x-super-admin.empty></div>
        @else
            <div class="overflow-x-auto">
                <table class="sa-table">
                    <caption class="sr-only">Ledger entries</caption>
                    <thead>
                        <tr>
                            <th scope="col">Date</th>
                            <th scope="col">Entry</th>
                            <th scope="col">Category</th>
                            <th scope="col">Project</th>
                            <th scope="col" class="num">Amount</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transactions as $transaction)
                            <tr>
                                <td class="whitespace-nowrap text-ink-2">{{ $transaction->transaction_date->format('j M Y') }}</td>
                                <td class="max-w-xs">
                                    <span class="block truncate font-medium">{{ $transaction->description }}</span>
                                    <span class="block text-xs text-ink-3">{{ $transaction->reference() }} · by {{ $transaction->creator?->name ?? 'Unknown' }}</span>
                                </td>
                                <td><x-super-admin.badge :tone="$transaction->type->tone()">{{ $transaction->category->label() }}</x-super-admin.badge></td>
                                <td class="text-ink-2">{{ $transaction->project?->name ?? '—' }}</td>
                                <td @class(['num font-semibold', 'text-success' => $transaction->type === \App\Enums\TransactionType::Revenue, 'text-ink' => $transaction->type !== \App\Enums\TransactionType::Revenue])>
                                    {{ $transaction->type === \App\Enums\TransactionType::Revenue ? '+' : '−' }} BDT {{ Number::format((float) $transaction->amount, 2) }}
                                </td>
                                <td class="text-right">
                                    <details data-sa-menu class="relative inline-block text-left">
                                        <summary class="inline-flex h-8 cursor-pointer items-center rounded-lg px-2.5 text-xs font-semibold text-ink-3 transition hover:bg-white hover:text-danger">Void</summary>
                                        <form method="POST" action="{{ route('super-admin.finance.transactions.destroy', $transaction) }}" class="glass-strong absolute right-0 z-20 mt-1 grid w-72 gap-3 rounded-2xl p-4 text-left" data-submit-state>
                                            @csrf
                                            @method('DELETE')
                                            <p class="text-sm text-ink-2">Void {{ $transaction->reference() }}? It leaves the totals but stays on record.</p>
                                            <x-super-admin.checkbox name="confirm_deletion" :id="'void-'.$transaction->id" label="Yes, void this entry." required />
                                            <x-super-admin.button type="submit" variant="danger" size="sm" busy-label="Voiding…">Void entry</x-super-admin.button>
                                        </form>
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-super-admin.card>

    <div class="mt-6">{{ $transactions->links('super-admin.partials.pagination') }}</div>
@endsection
