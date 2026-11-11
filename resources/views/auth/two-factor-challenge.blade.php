@extends('layouts.auth', ['title' => 'Two-step verification'])

@section('content')
    <p class="eyebrow text-brass">Two-step verification</p>
    <h1 class="mt-6 font-display text-[clamp(2.25rem,5vw,3.25rem)] leading-[1.02] font-medium tracking-[-0.03em]">Confirm it’s you</h1>
    <p class="mt-4 leading-relaxed text-paper/70">Enter the six-digit code from your authenticator app to finish signing in.</p>

    <form method="POST" action="{{ route('two-factor.login.store') }}" class="mt-10 grid gap-6" data-submit-state>
        @csrf

        <x-form.input
            name="code"
            label="Authentication code"
            tone="dark"
            inputmode="numeric"
            pattern="[0-9]*"
            maxlength="6"
            autofocus
            autocomplete="one-time-code"
        />

        <details class="border-t border-paper/12 pt-6" @if ($errors->has('recovery_code')) open @endif>
            <summary class="cursor-pointer text-sm font-medium text-brass">Lost your device? Use a recovery code</summary>
            <div class="mt-5">
                <x-form.input
                    name="recovery_code"
                    label="Recovery code"
                    tone="dark"
                    maxlength="64"
                    autocomplete="off"
                    autocapitalize="none"
                    spellcheck="false"
                />
            </div>
        </details>

        <x-form.submit variant="primary" busy-label="Verifying…">Verify and sign in</x-form.submit>
    </form>

    <p class="mt-10 border-t border-paper/12 pt-8 text-sm text-paper/70">
        <a href="{{ route('login') }}" class="font-medium text-paper underline underline-offset-4 hover:text-brass">Back to sign in</a>
    </p>
@endsection
