@extends('layouts.workspace', ['title' => 'Add designation'])

@section('content')
    <a href="{{ route('admin.designations.index') }}" class="inline-flex min-h-11 items-center gap-3 text-sm text-paper/65 transition-colors hover:text-paper">
        <x-icon name="arrow-left" class="size-4 text-brass" />
        All designations
    </a>

    <x-workspace.page-header class="mt-4" eyebrow="People" title="Add a designation" description="It becomes available straight away when adding or editing an employee." />

    <form method="POST" action="{{ route('admin.designations.store') }}" class="mt-8 grid max-w-4xl gap-8" data-submit-state>
        @csrf

        @include('admin.designations.partials.form', ['designation' => null])

        <div class="flex flex-wrap items-center gap-6">
            <x-form.submit variant="primary" busy-label="Adding…" class="sm:w-auto">Add designation</x-form.submit>
            <a href="{{ route('admin.designations.index') }}" class="text-sm text-paper/65 underline-offset-4 hover:text-paper hover:underline">Cancel</a>
        </div>
    </form>
@endsection
