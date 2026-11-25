@extends('layouts.super-admin', ['title' => 'Add administrator'])

@section('content')
    <a href="{{ route('super-admin.admins.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-3 transition hover:text-ink">
        <x-icon name="arrow-left" class="size-4" />Administrators
    </a>

    <x-super-admin.page-header class="mt-4" eyebrow="Organisation" title="Add an administrator" description="The account starts with a temporary password that you share privately. They must choose their own password the first time they sign in at /admin/login." />

    <form method="POST" action="{{ route('super-admin.admins.store') }}" class="mt-8 grid max-w-3xl gap-6" data-submit-state>
        @csrf

        <x-super-admin.card title="Account" icon="user">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-super-admin.field name="name" label="Full name" required maxlength="255" autocomplete="off" />
                <x-super-admin.field name="email" type="email" label="Email address" required maxlength="255" autocomplete="off" />
                <div class="sm:col-span-2">
                    <x-super-admin.field name="password" type="password" label="Temporary password" required maxlength="128" autocomplete="new-password" hint="At least 12 characters with upper- and lower-case letters, a number and a symbol." />
                </div>
            </div>
        </x-super-admin.card>

        <div class="flex flex-wrap items-center gap-3">
            <x-super-admin.button type="submit" icon="plus" busy-label="Creating…">Create administrator</x-super-admin.button>
            <x-super-admin.button :href="route('super-admin.admins.index')" variant="ghost">Cancel</x-super-admin.button>
        </div>
    </form>
@endsection
