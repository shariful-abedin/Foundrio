@extends('layouts.super-admin', ['title' => 'Edit '.$administrator->name])

@section('content')
    <a href="{{ route('super-admin.admins.show', $administrator) }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-3 transition hover:text-ink">
        <x-icon name="arrow-left" class="size-4" />{{ $administrator->name }}
    </a>

    <x-super-admin.page-header class="mt-4" eyebrow="Administrator" title="Edit details" description="Change the name or sign-in email address. The password is reset separately from the administrator’s page." />

    <form method="POST" action="{{ route('super-admin.admins.update', $administrator) }}" class="mt-8 grid max-w-3xl gap-6" data-submit-state>
        @csrf
        @method('PUT')

        <x-super-admin.card title="Account" icon="user">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-super-admin.field name="name" label="Full name" :value="$administrator->name" required maxlength="255" />
                <x-super-admin.field name="email" type="email" label="Email address" :value="$administrator->email" required maxlength="255" />
            </div>
        </x-super-admin.card>

        <div class="flex flex-wrap items-center gap-3">
            <x-super-admin.button type="submit" icon="check-circle" busy-label="Saving…">Save changes</x-super-admin.button>
            <x-super-admin.button :href="route('super-admin.admins.show', $administrator)" variant="ghost">Cancel</x-super-admin.button>
        </div>
    </form>
@endsection
