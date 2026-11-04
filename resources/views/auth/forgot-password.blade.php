@extends('layouts.auth', ['title' => 'Reset your password'])

@section('content')
    <p class="eyebrow text-brass-deep">Account recovery</p>
    <h1 class="mt-6 font-display text-[clamp(2.25rem,5vw,3.25rem)] leading-[1.02] font-medium tracking-[-0.03em]">Forgot your password?</h1>
    <p class="mt-4 leading-relaxed text-slate">Enter the email address of your account and we will send you a 6-digit code to choose a new password.</p>

    @if (session('status'))
        <x-form.alert class="mt-8">{{ session('status') }}</x-form.alert>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-10 grid gap-6" data-submit-state>
        @csrf

        <x-form.input
            name="email"
            type="email"
            label="Email address"
            :value="old('email')"
            required
            autofocus
            maxlength="255"
            autocomplete="username"
            autocapitalize="none"
            spellcheck="false"
        />

        <x-form.submit busy-label="Sending…">Send code</x-form.submit>
    </form>

    <p class="mt-10 border-t border-ink/10 pt-8 text-sm text-slate">
        Remembered it?
        <a href="{{ route('login') }}" class="font-medium text-ink underline underline-offset-4 hover:text-brass-deep">Back to sign in</a>
    </p>
@endsection
