@extends('layouts.auth', ['title' => 'Staff sign in'])

@section('content')
    <p class="eyebrow text-brass">Staff portal</p>
    <h1 class="mt-6 font-display text-[clamp(2.25rem,5vw,3.25rem)] leading-[1.02] font-medium tracking-[-0.03em]">Staff sign in</h1>
    <p class="mt-4 leading-relaxed text-paper/70">Super administrators, administrators and employees all sign in here. You will be taken to the dashboard for your role.</p>

    @if (session('status'))
        <x-form.alert tone="dark" class="mt-8">{{ session('status') }}</x-form.alert>
    @endif

    @auth
        <x-form.alert tone="dark" class="mt-8">
            You are signed in as {{ auth()->user()->name }}. Signing in here signs you out of that account first.
            <a href="{{ route(auth()->user()->role->homeRoute()) }}" class="font-medium underline underline-offset-4">Go to your dashboard</a>
        </x-form.alert>
    @endauth

    {{-- No "remember me": staff sessions end with the browser session. --}}
    <form method="POST" action="{{ route('admin.login.store') }}" class="mt-10 grid gap-6" data-submit-state>
        @csrf

        <x-form.input
            name="email"
            type="email"
            label="Email address"
            tone="dark"
            :value="old('email')"
            required
            autofocus
            maxlength="255"
            autocomplete="username"
            autocapitalize="none"
            spellcheck="false"
        />

        <x-form.input
            name="password"
            type="password"
            label="Password"
            tone="dark"
            required
            maxlength="255"
            autocomplete="current-password"
        />

        <div class="flex justify-end">
            <a href="{{ route('password.request') }}" class="text-sm font-medium text-brass underline-offset-4 hover:underline">Forgot password?</a>
        </div>

        <x-form.submit variant="primary" busy-label="Signing in…">Sign in</x-form.submit>
    </form>
@endsection
