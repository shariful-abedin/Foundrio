@extends('layouts.workspace', ['title' => 'Edit '.$employee->name])

@section('content')
    <a href="{{ route('admin.employees.show', $employee) }}" class="inline-flex min-h-11 items-center gap-3 text-sm text-paper/65 transition-colors hover:text-paper">
        <x-icon name="arrow-left" class="size-4 text-brass" />
        Back to {{ $employee->name }}
    </a>

    <x-workspace.page-header class="mt-6" eyebrow="Employees" :title="'Edit '.$employee->name" description="The employee's role and password cannot be changed here. They can reset a forgotten password from the sign-in page." />

    <form method="POST" action="{{ route('admin.employees.update', $employee) }}" class="mt-10 grid max-w-4xl gap-8" data-submit-state>
        @csrf
        @method('PUT')

        @include('admin.employees.partials.form')

        <div class="flex flex-wrap items-center gap-6">
            <x-form.submit variant="primary" busy-label="Saving…" class="sm:w-auto">Save changes</x-form.submit>
            <a href="{{ route('admin.employees.show', $employee) }}" class="text-sm text-paper/65 underline-offset-4 hover:text-paper hover:underline">Cancel</a>
        </div>
    </form>
@endsection
