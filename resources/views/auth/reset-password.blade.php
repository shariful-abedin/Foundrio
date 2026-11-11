@extends('layouts.auth', ['title' => 'Choose a new password'])

@section('content')
    <p class="eyebrow text-brass">Account recovery</p>
    <h1 class="mt-6 font-display text-[clamp(2.25rem,5vw,3.25rem)] leading-[1.02] font-medium tracking-[-0.03em]">Choose a new password</h1>
    <p class="mt-4 leading-relaxed text-paper/70">Your email address is verified. Choose a new password for {{ $email }}. It replaces the old one immediately and signs out any device that was remembered.</p>

    <form method="POST" action="{{ route('password.update') }}" class="mt-10 grid gap-6" data-submit-state>
        @csrf

        <x-form.input
            name="password"
            type="password"
            label="New password"
            tone="dark"
            hint="At least 12 characters, including upper- and lower-case letters, a number and a symbol."
            required
            autofocus
            maxlength="128"
            autocomplete="new-password"
        />

        <x-form.input
            name="password_confirmation"
            type="password"
            label="Confirm new password"
            tone="dark"
            required
            maxlength="128"
            autocomplete="new-password"
        />

        <x-form.submit variant="primary" busy-label="Saving…">Reset password</x-form.submit>
    </form>

    <p class="mt-10 border-t border-paper/12 pt-8 text-sm text-paper/70">
        <a href="{{ route('login') }}" class="font-medium text-paper underline underline-offset-4 hover:text-brass">Back to sign in</a>
    </p>
@endsection
