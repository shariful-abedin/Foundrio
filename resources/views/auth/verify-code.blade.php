@use('App\Services\Auth\VerificationService')

@extends('layouts.auth', ['title' => 'Enter your code'])

@section('content')
    <p class="eyebrow text-brass">Account recovery</p>
    <h1 class="mt-6 font-display text-[clamp(2.25rem,5vw,3.25rem)] leading-[1.02] font-medium tracking-[-0.03em]">Check your email</h1>
    <p class="mt-4 leading-relaxed text-paper/70">If an account exists for {{ $email }}, we sent it a 6-digit code. Enter it below to choose a new password.</p>

    @if (session('status'))
        <x-form.alert tone="dark" class="mt-8">{{ session('status') }}</x-form.alert>
    @endif

    @error('resend')
        <x-form.alert type="error" tone="dark" class="mt-8">{{ $message }}</x-form.alert>
    @enderror

    <form method="POST" action="{{ route('password.verify.store') }}" class="mt-10 grid gap-6" data-submit-state>
        @csrf

        <x-form.input
            name="code"
            label="Verification code"
            tone="dark"
            :hint="__('The code expires :minutes minutes after it was sent. If it has not arrived, check your spam folder.', ['minutes' => VerificationService::CODE_LIFETIME_MINUTES])"
            required
            autofocus
            minlength="6"
            maxlength="6"
            pattern="[0-9]{6}"
            inputmode="numeric"
            autocomplete="one-time-code"
            spellcheck="false"
            class="font-mono text-lg tracking-[0.5em]"
        />

        <x-form.submit variant="primary" busy-label="Verifying…">Verify</x-form.submit>
    </form>

    <form method="POST" action="{{ route('password.verify.resend') }}" class="mt-6" data-submit-state>
        @csrf

        <p class="text-sm text-paper/70">
            Didn’t receive a code?
            <button type="submit" class="font-medium text-paper underline underline-offset-4 hover:text-brass disabled:cursor-wait disabled:opacity-60" data-submit-button>
                <span data-submit-label>Send a new code</span>
            </button>
        </p>
    </form>

    <p class="mt-10 border-t border-paper/12 pt-8 text-sm text-paper/70">
        <a href="{{ route('password.request') }}" class="font-medium text-paper underline underline-offset-4 hover:text-brass">Use a different email address</a>
    </p>
@endsection
