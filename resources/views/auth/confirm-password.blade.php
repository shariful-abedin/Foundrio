@extends('layouts.auth', ['title' => 'Confirm your password'])

@section('content')
    <p class="eyebrow text-brass-deep">Security check</p>
    <h1 class="mt-6 font-display text-[clamp(2.25rem,5vw,3.25rem)] leading-[1.02] font-medium tracking-[-0.03em]">Confirm your password</h1>
    <p class="mt-4 leading-relaxed text-slate">You are about to change a security setting. Enter your password to continue.</p>

    <form method="POST" action="{{ route('password.confirm.store') }}" class="mt-10 grid gap-6" data-submit-state>
        @csrf

        <x-form.input
            name="password"
            type="password"
            label="Password"
            required
            autofocus
            maxlength="255"
            autocomplete="current-password"
        />

        <x-form.submit busy-label="Confirming…">Confirm</x-form.submit>
    </form>

    <div class="mt-10 flex flex-wrap items-center justify-between gap-4 border-t border-ink/10 pt-6 text-sm text-slate">
        <p>Signed in as <span class="font-medium text-ink">{{ auth()->user()->email }}</span></p>
        <x-portal.sign-out class="text-brass-deep hover:text-ink" />
    </div>
@endsection
