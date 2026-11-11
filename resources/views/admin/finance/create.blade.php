@extends('layouts.workspace', ['title' => 'Record a transaction'])

@section('content')
    <a href="{{ route('admin.finance.index') }}" class="inline-flex min-h-11 items-center gap-3 text-sm text-paper/65 transition-colors hover:text-paper">
        <x-icon name="arrow-left" class="size-4 text-brass" />
        Finance
    </a>

    <x-workspace.page-header class="mt-6" eyebrow="Company" title="Record a transaction" description="The entry is recorded under your name and updates the company balance immediately." />

    <form method="POST" action="{{ route('admin.finance.store') }}" class="mt-10 grid max-w-3xl gap-8" data-submit-state>
        @csrf

        <x-workspace.panel title="Transaction">
            <div class="grid gap-6 md:grid-cols-2">
                <x-form.select tone="dark" name="type" label="Type" :options="$types" :selected="old('type', $selectedType)" placeholder="Revenue or expense" required />

                @php
                    $categoryError = $errors->first('category');
                    $selectedCategory = old('category');
                @endphp
                <div class="grid content-start gap-2">
                    <label for="category" class="text-sm font-medium text-paper/85">Category</label>
                    <div class="relative">
                        <select id="category" name="category" required @if ($categoryError) aria-invalid="true" aria-describedby="category-error" @endif class="block h-11 w-full cursor-pointer appearance-none rounded-lg border border-paper/15 bg-charcoal pr-9 pl-3.5 text-[0.95rem] text-paper shadow-card scheme-light transition-colors hover:border-paper/35 focus:border-brass focus:ring-1 focus:ring-brass focus:outline-none aria-invalid:border-red-400 [&_option]:bg-charcoal [&_option]:text-paper">
                            <option value="">Choose a category</option>
                            @foreach ($categories as $group => $options)
                                <optgroup label="{{ $group }}">
                                    @foreach ($options as $value => $label)
                                        <option value="{{ $value }}" @selected($selectedCategory === $value)>{{ $label }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-brass" />
                    </div>
                    @if ($categoryError)
                        <p id="category-error" class="text-sm leading-relaxed text-red-300">{{ $categoryError }}</p>
                    @endif
                </div>

                <x-form.input tone="dark" name="amount" type="number" label="Amount (BDT)" :value="old('amount')" min="0.01" step="0.01" inputmode="decimal" required />
                <x-form.input tone="dark" name="transaction_date" type="date" label="Date" :value="old('transaction_date', now()->toDateString())" :max="now()->toDateString()" required />

                <div class="md:col-span-2">
                    <x-form.input tone="dark" name="description" label="Description" :value="old('description')" placeholder="e.g. Second instalment from client" required maxlength="255" />
                </div>
                <div class="md:col-span-2">
                    <x-form.select tone="dark" name="project_id" label="Related project" :options="$projects" :selected="old('project_id')" placeholder="Not linked to a project" />
                </div>
            </div>
        </x-workspace.panel>

        <div class="flex flex-wrap items-center gap-6">
            <x-form.submit variant="primary" busy-label="Recording…" class="sm:w-auto">Record transaction</x-form.submit>
            <a href="{{ route('admin.finance.index') }}" class="text-sm text-paper/65 underline-offset-4 hover:text-paper hover:underline">Cancel</a>
        </div>
    </form>
@endsection
