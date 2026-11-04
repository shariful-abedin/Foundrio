@extends('layouts.auth', ['title' => 'Sign in', 'fullPagePhoto' => true])

@section('content')
    <p class="eyebrow text-brass-deep">Secure sign-in</p>
    <h1 class="mt-6 font-display text-[clamp(2.25rem,5vw,3.25rem)] leading-[1.02] font-medium tracking-[-0.03em]">Welcome back</h1>
    <p class="mt-4 leading-relaxed text-slate">Sign in with the email address and password of your {{ config('site.name') }} account.</p>

    @if (session('status'))
        <x-form.alert class="mt-8">{{ session('status') }}</x-form.alert>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="mt-10 grid gap-6" data-submit-state>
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

        <x-form.input
            name="password"
            type="password"
            label="Password"
            required
            maxlength="255"
            autocomplete="current-password"
        />

        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
            <label class="inline-flex min-h-11 cursor-pointer items-center gap-3 text-sm text-steel">
                <input type="checkbox" name="remember" value="1" class="size-4 cursor-pointer accent-ink" @checked(old('remember'))>
                Remember me
            </label>

            <a href="{{ route('password.request') }}" class="text-sm font-medium text-brass-deep underline-offset-4 hover:underline">Forgot password?</a>
        </div>

        <x-form.submit busy-label="Signing in…">Sign in</x-form.submit>
    </form>

    @if (Route::has('register'))
        <p class="mt-10 border-t border-ink/10 pt-8 text-sm text-slate">
            New to {{ config('site.name') }}?
            <a href="{{ route('register') }}" class="font-medium text-ink underline underline-offset-4 hover:text-brass-deep">Create an account</a>
        </p>
    @endif
@endsection
