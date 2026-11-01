@extends('layouts.workspace', ['title' => 'Add employee'])

@section('content')
    <a href="{{ route('admin.employees.index') }}" class="inline-flex min-h-11 items-center gap-3 text-sm text-paper/65 transition-colors hover:text-paper">
        <x-icon name="arrow-left" class="size-4 text-brass" />
        All employees
    </a>

    <x-workspace.page-header
        class="mt-6"
        eyebrow="Employees"
        title="Add an employee"
        :description="auth()->user()->isSuperAdmin()
            ? 'Create the account, then share the temporary password with the employee privately.'
            : 'The employee will be managed by you. Share the temporary password with them privately.'"
    />

    <form method="POST" action="{{ route('admin.employees.store') }}" class="mt-10 grid max-w-4xl gap-8" data-submit-state>
        @csrf

        @include('admin.employees.partials.form', ['employee' => null])

        <div class="flex flex-wrap items-center gap-6">
            <x-form.submit variant="primary" busy-label="Creating…" class="sm:w-auto">Create employee account</x-form.submit>
            <a href="{{ route('admin.employees.index') }}" class="text-sm text-paper/65 underline-offset-4 hover:text-paper hover:underline">Cancel</a>
        </div>
    </form>
@endsection
