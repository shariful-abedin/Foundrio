@extends('layouts.auth', ['title' => 'Two-step verification'])

@section('content')
    <p class="eyebrow text-brass-deep">Two-step verification</p>
    <h1 class="mt-6 font-display text-[clamp(2.25rem,5vw,3.25rem)] leading-[1.02] font-medium tracking-[-0.03em]">Confirm it’s you</h1>
    <p class="mt-4 leading-relaxed text-slate">Enter the six-digit code from your authenticator app to finish signing in.</p>

    <form method="POST" action="{{ route('two-factor.login.store') }}" class="mt-10 grid gap-6" data-submit-state>
        @csrf

        <x-form.input
            name="code"
            label="Authentication code"
            inputmode="numeric"
            pattern="[0-9]*"
            maxlength="6"
            autofocus
            autocomplete="one-time-code"
        />

        <details class="border-t border-ink/10 pt-6" @if ($errors->has('recovery_code')) open @endif>
            <summary class="cursor-pointer text-sm font-medium text-brass-deep">Lost your device? Use a recovery code</summary>
            <div class="mt-5">
                <x-form.input
                    name="recovery_code"
                    label="Recovery code"
                    maxlength="64"
                    autocomplete="off"
                    autocapitalize="none"
                    spellcheck="false"
                />
            </div>
        </details>

        <x-form.submit busy-label="Verifying…">Verify and sign in</x-form.submit>
    </form>

    <p class="mt-10 border-t border-ink/10 pt-8 text-sm text-slate">
        <a href="{{ route('login') }}" class="font-medium text-ink underline underline-offset-4 hover:text-brass-deep">Back to sign in</a>
    </p>
@endsection
