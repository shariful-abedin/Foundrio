@extends('layouts.super-admin', ['title' => 'Hire employee'])

@section('content')
    <a href="{{ route('super-admin.employees.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-3 transition hover:text-ink">
        <x-icon name="arrow-left" class="size-4" />Employees
    </a>

    <x-super-admin.page-header class="mt-4" eyebrow="Organisation" title="Hire an employee" description="Creates the employee’s account and staff profile with a temporary password. They sign in at /admin/login and must choose their own password first." />

    <form method="POST" action="{{ route('super-admin.employees.store') }}" class="mt-8 grid max-w-4xl gap-6" data-submit-state>
        @csrf
        @include('super-admin.employees.partials.form', ['employee' => null])

        <div class="flex flex-wrap items-center gap-3">
            <x-super-admin.button type="submit" icon="plus" busy-label="Creating…">Create employee account</x-super-admin.button>
            <x-super-admin.button :href="route('super-admin.employees.index')" variant="ghost">Cancel</x-super-admin.button>
        </div>
    </form>
@endsection
