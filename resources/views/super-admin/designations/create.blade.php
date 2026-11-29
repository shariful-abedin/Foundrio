@extends('layouts.super-admin', ['title' => 'Add designation'])

@section('content')
    <a href="{{ route('super-admin.designations.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-3 transition hover:text-ink">
        <x-icon name="arrow-left" class="size-4" />Designations
    </a>

    <x-super-admin.page-header class="mt-4" title="Add a designation" />

    <form method="POST" action="{{ route('super-admin.designations.store') }}" class="mt-4 grid max-w-3xl gap-4" data-submit-state>
        @csrf

        @include('super-admin.designations.partials.form', ['designation' => null])

        <div class="flex flex-wrap items-center gap-3">
            <x-super-admin.button type="submit" icon="plus" busy-label="Adding…">Add designation</x-super-admin.button>
            <x-super-admin.button :href="route('super-admin.designations.index')" variant="ghost">Cancel</x-super-admin.button>
        </div>
    </form>
@endsection
