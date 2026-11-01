@extends('layouts.workspace', ['title' => 'Edit '.$administrator->name])

@section('content')
    <a href="{{ route('admin.admins.show', $administrator) }}" class="inline-flex min-h-11 items-center gap-3 text-sm text-paper/65 transition-colors hover:text-paper">
        <x-icon name="arrow-left" class="size-4 text-brass" />
        Back to {{ $administrator->name }}
    </a>

    <x-workspace.page-header class="mt-6" eyebrow="Company" :title="'Edit '.$administrator->name" description="The role and password cannot be changed here. Administrators can reset a forgotten password from the sign-in page." />

    <form method="POST" action="{{ route('admin.admins.update', $administrator) }}" class="mt-10 grid max-w-4xl gap-8" data-submit-state>
        @csrf
        @method('PUT')

        <x-workspace.panel title="Account">
            <div class="grid gap-6 md:grid-cols-2">
                <x-form.input tone="dark" name="name" label="Full name" :value="old('name', $administrator->name)" required maxlength="255" autocomplete="off" />
                <x-form.input tone="dark" name="email" type="email" label="Email address (used to sign in)" :value="old('email', $administrator->email)" required maxlength="255" autocomplete="off" autocapitalize="none" spellcheck="false" />
            </div>
        </x-workspace.panel>

        <div class="flex flex-wrap items-center gap-6">
            <x-form.submit variant="primary" busy-label="Saving…" class="sm:w-auto">Save changes</x-form.submit>
            <a href="{{ route('admin.admins.show', $administrator) }}" class="text-sm text-paper/65 underline-offset-4 hover:text-paper hover:underline">Cancel</a>
        </div>
    </form>
@endsection
