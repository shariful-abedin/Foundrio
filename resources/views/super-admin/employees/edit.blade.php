@extends('layouts.super-admin', ['title' => 'Edit '.$employee->name])

@section('content')
    <a href="{{ route('super-admin.employees.show', $employee) }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-3 transition hover:text-ink">
        <x-icon name="arrow-left" class="size-4" />{{ $employee->name }}
    </a>

    <x-super-admin.page-header class="mt-4" eyebrow="Employee" title="Edit details" description="Your changes override the administrator’s. The password is never changed here." />

    <form method="POST" action="{{ route('super-admin.employees.update', $employee) }}" class="mt-8 grid max-w-4xl gap-6" data-submit-state>
        @csrf
        @method('PUT')
        @include('super-admin.employees.partials.form', ['employee' => $employee])

        <div class="flex flex-wrap items-center gap-3">
            <x-super-admin.button type="submit" icon="check-circle" busy-label="Saving…">Save changes</x-super-admin.button>
            <x-super-admin.button :href="route('super-admin.employees.show', $employee)" variant="ghost">Cancel</x-super-admin.button>
        </div>
    </form>
@endsection
