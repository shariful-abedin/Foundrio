@extends('layouts.workspace', ['title' => 'Add administrator'])

@section('content')
    <a href="{{ route('admin.admins.index') }}" class="inline-flex min-h-11 items-center gap-3 text-sm text-paper/65 transition-colors hover:text-paper">
        <x-icon name="arrow-left" class="size-4 text-brass" />
        All administrators
    </a>

    <x-workspace.page-header class="mt-6" eyebrow="Company" title="Add an administrator" description="Administrators create employees, projects and tasks, and see only their own. They cannot see company finances or manage other administrators." />

    <form method="POST" action="{{ route('admin.admins.store') }}" class="mt-10 grid max-w-4xl gap-8" data-submit-state>
        @csrf

        <x-workspace.panel title="Account">
            <div class="grid gap-6 md:grid-cols-2">
                <x-form.input tone="dark" name="name" label="Full name" :value="old('name')" required maxlength="255" autocomplete="off" />
                <x-form.input tone="dark" name="email" type="email" label="Email address (used to sign in)" :value="old('email')" required maxlength="255" autocomplete="off" autocapitalize="none" spellcheck="false" />
                <x-form.input
                    tone="dark"
                    name="password"
                    type="password"
                    label="Temporary password"
                    hint="At least 12 characters with upper- and lower-case letters, a number and a symbol. The administrator must replace it when they first sign in."
                    required
                    maxlength="128"
                    autocomplete="new-password"
                />
                <x-form.input tone="dark" name="password_confirmation" type="password" label="Confirm temporary password" required maxlength="128" autocomplete="new-password" />
            </div>
        </x-workspace.panel>

        <div class="flex flex-wrap items-center gap-6">
            <x-form.submit variant="primary" busy-label="Creating…" class="sm:w-auto">Create administrator account</x-form.submit>
            <a href="{{ route('admin.admins.index') }}" class="text-sm text-paper/65 underline-offset-4 hover:text-paper hover:underline">Cancel</a>
        </div>
    </form>
@endsection
