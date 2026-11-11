@extends('layouts.auth', ['title' => 'Sign in'])

@section('content')
    <p class="eyebrow text-brass">Secure sign-in</p>
    <h1 class="mt-6 font-display text-[clamp(2.25rem,5vw,3.25rem)] leading-[1.02] font-medium tracking-[-0.03em]">Welcome back</h1>
    <p class="mt-4 leading-relaxed text-paper/70">Sign in with the email address and password of your {{ config('site.name') }} account.</p>

    @if (session('status'))
        <x-form.alert tone="dark" class="mt-8">{{ session('status') }}</x-form.alert>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="mt-10 grid gap-6" data-submit-state>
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

        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
            <label class="inline-flex min-h-11 cursor-pointer items-center gap-3 text-sm text-paper/75">
                <input type="checkbox" name="remember" value="1" class="size-4 cursor-pointer accent-brass" @checked(old('remember'))>
                Remember me
            </label>

            <a href="{{ route('password.request') }}" class="text-sm font-medium text-brass underline-offset-4 hover:underline">Forgot password?</a>
        </div>

        <x-form.submit variant="primary" busy-label="Signing in…">Sign in</x-form.submit>
    </form>

    @if (Route::has('register'))
        <p class="mt-10 border-t border-paper/12 pt-8 text-sm text-paper/70">
            New to {{ config('site.name') }}?
            <a href="{{ route('register') }}" class="font-medium text-paper underline underline-offset-4 hover:text-brass">Create an account</a>
        </p>
    @endif
@endsection
