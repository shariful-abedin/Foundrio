@extends('layouts.auth', ['title' => 'Change password'])

@section('content')
    <p class="eyebrow text-brass-deep">Account security</p>

    @if ($user->mustChangePassword())
        <h1 class="mt-6 font-display text-[clamp(2.25rem,5vw,3.25rem)] leading-[1.02] font-medium tracking-[-0.03em]">Choose a new password</h1>
        <p class="mt-4 leading-relaxed text-slate">Your account was set up with a temporary password. Choose your own password to continue.</p>
    @else
        <h1 class="mt-6 font-display text-[clamp(2.25rem,5vw,3.25rem)] leading-[1.02] font-medium tracking-[-0.03em]">Change your password</h1>
        <p class="mt-4 leading-relaxed text-slate">Enter your current password, then choose a new one.</p>
    @endif

    @if (session('status') === 'password-updated')
        <x-form.alert class="mt-8">
            Your password has been updated.
            <a href="{{ route('dashboard') }}" class="font-medium underline underline-offset-4">Continue</a>
        </x-form.alert>
    @endif

    <form method="POST" action="{{ route('user-password.update') }}" class="mt-10 grid gap-6" data-submit-state>
        @csrf
        @method('PUT')

        <x-form.input
            name="current_password"
            type="password"
            label="Current password"
            bag="updatePassword"
            required
            autofocus
            maxlength="255"
            autocomplete="current-password"
        />

        <x-form.input
            name="password"
            type="password"
            label="New password"
            bag="updatePassword"
            hint="At least 12 characters, including upper- and lower-case letters, a number and a symbol."
            required
            maxlength="128"
            autocomplete="new-password"
        />

        <x-form.input
            name="password_confirmation"
            type="password"
            label="Confirm new password"
            bag="updatePassword"
            required
            maxlength="128"
            autocomplete="new-password"
        />

        <x-form.submit busy-label="Saving…">Update password</x-form.submit>
    </form>

    <div class="mt-10 flex flex-wrap items-center justify-between gap-4 border-t border-ink/10 pt-6 text-sm text-slate">
        @if ($user->mustChangePassword())
            <p>Signed in as <span class="font-medium text-ink">{{ $user->email }}</span></p>
        @else
            <a href="{{ route('dashboard') }}" class="font-medium text-ink underline underline-offset-4 hover:text-brass-deep">Back to dashboard</a>
        @endif
        <x-portal.sign-out class="text-brass-deep hover:text-ink" />
    </div>
@endsection
