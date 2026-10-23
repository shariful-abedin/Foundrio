@extends('layouts.auth', ['title' => 'Choose a new password'])

@section('content')
    <p class="eyebrow text-brass-deep">Account recovery</p>
    <h1 class="mt-6 font-display text-[clamp(2.25rem,5vw,3.25rem)] leading-[1.02] font-medium tracking-[-0.03em]">Choose a new password</h1>
    <p class="mt-4 leading-relaxed text-slate">Your new password replaces the old one immediately and signs out any device that was remembered.</p>

    <form method="POST" action="{{ route('password.update') }}" class="mt-10 grid gap-6" data-submit-state>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-form.input
            name="email"
            type="email"
            label="Email address"
            :value="old('email', $request->query('email'))"
            required
            maxlength="255"
            autocomplete="username"
            autocapitalize="none"
            spellcheck="false"
        />

        <x-form.input
            name="password"
            type="password"
            label="New password"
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
            required
            maxlength="128"
            autocomplete="new-password"
        />

        <x-form.submit busy-label="Saving…">Reset password</x-form.submit>
    </form>

    <p class="mt-10 border-t border-ink/10 pt-8 text-sm text-slate">
        <a href="{{ route('login') }}" class="font-medium text-ink underline underline-offset-4 hover:text-brass-deep">Back to sign in</a>
    </p>
@endsection
