@extends('layouts.auth', ['title' => 'Confirm your password'])

@section('content')
    <p class="eyebrow text-brass">Security check</p>
    <h1 class="mt-6 font-display text-[clamp(2.25rem,5vw,3.25rem)] leading-[1.02] font-medium tracking-[-0.03em]">Confirm your password</h1>
    <p class="mt-4 leading-relaxed text-paper/70">You are about to change a security setting. Enter your password to continue.</p>

    <form method="POST" action="{{ route('password.confirm.store') }}" class="mt-10 grid gap-6" data-submit-state>
        @csrf

        <x-form.input
            name="password"
            type="password"
            label="Password"
            tone="dark"
            required
            autofocus
            maxlength="255"
            autocomplete="current-password"
        />

        <x-form.submit variant="primary" busy-label="Confirming…">Confirm</x-form.submit>
    </form>

    <div class="mt-10 flex flex-wrap items-center justify-between gap-4 border-t border-paper/12 pt-6 text-sm text-paper/70">
        <p>Signed in as <span class="font-medium text-paper">{{ auth()->user()->email }}</span></p>
        <x-portal.sign-out class="text-brass hover:text-paper" />
    </div>
@endsection
