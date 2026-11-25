@extends('layouts.super-admin', ['title' => 'Record ledger entry'])

@section('content')
    <a href="{{ route('super-admin.finance.transactions.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-3 transition hover:text-ink">
        <x-icon name="arrow-left" class="size-4" />Ledger
    </a>

    <x-super-admin.page-header class="mt-4" eyebrow="Finance" title="Record a ledger entry" description="A payment received is revenue; money spent is an expense. Tie it to a project to track that project’s budget." />

    <form method="POST" action="{{ route('super-admin.finance.transactions.store') }}" class="mt-8 grid max-w-3xl gap-6" data-submit-state>
        @csrf

        <x-super-admin.card title="Entry" icon="wallet">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-super-admin.select name="type" label="Type" :options="$types" :selected="$selectedType" placeholder="Choose a type" required />
                <x-super-admin.select name="category" label="Category" :options="$categories" placeholder="Choose a category" required hint="Revenue categories for payments, expense categories for spending." />
                <x-super-admin.field name="amount" type="number" label="Amount (BDT)" required min="0.01" step="0.01" inputmode="decimal" />
                <x-super-admin.field name="transaction_date" type="date" label="Date" :value="now()->toDateString()" :max="now()->toDateString()" required />
                <div class="sm:col-span-2">
                    <x-super-admin.field name="description" label="Description" required maxlength="255" placeholder="e.g. Second instalment from the client" />
                </div>
                <div class="sm:col-span-2">
                    <x-super-admin.select name="project_id" label="Project" :options="$projects" :selected="$selectedProject" placeholder="Not tied to a project" />
                </div>
            </div>
        </x-super-admin.card>

        <div class="flex flex-wrap items-center gap-3">
            <x-super-admin.button type="submit" icon="check-circle" busy-label="Recording…">Record entry</x-super-admin.button>
            <x-super-admin.button :href="route('super-admin.finance.transactions.index')" variant="ghost">Cancel</x-super-admin.button>
        </div>
    </form>
@endsection
