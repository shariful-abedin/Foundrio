@php
    $currentUser = auth()->user();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} — {{ config('site.name') }}</title>
        <meta name="robots" content="noindex, nofollow">
        <meta name="theme-color" content="{{ config('site.theme_color') }}">

        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        @fonts
        @vite(['resources/css/app.css', 'resources/js/portal.js'])
    </head>
    <body class="flex min-h-screen flex-col">
        <a href="#main" class="skip-link">Skip to main content</a>

        <header class="bg-ink text-paper">
            <div class="container-site flex h-16 items-center justify-between gap-6 lg:h-19">
                <a href="{{ route('dashboard') }}" class="shrink-0" aria-label="{{ config('site.name') }} — {{ $currentUser->role->label() }} home">
                    <x-site.logo />
                </a>

                <div class="flex items-center gap-4 sm:gap-6">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 items-center justify-center border border-paper/25 font-display text-sm font-medium" aria-hidden="true">{{ $currentUser->initials() }}</span>
                        <p class="hidden leading-tight sm:block">
                            <span class="block text-sm font-medium">{{ $currentUser->name }}</span>
                            <span class="mt-1 block text-[0.68rem] tracking-[0.2em] text-paper/55 uppercase">{{ $currentUser->role->label() }}</span>
                        </p>
                    </div>
                    <span class="h-6 w-px bg-paper/15" aria-hidden="true"></span>
                    <x-portal.sign-out class="text-paper/75 hover:text-paper" />
                </div>
            </div>
        </header>

        <main id="main" tabindex="-1" class="container-site grow py-12 sm:py-16 lg:py-20">
            @yield('content')
        </main>

        <footer class="border-t border-ink/10">
            <div class="container-site flex flex-wrap items-center justify-between gap-4 py-6 text-sm text-slate">
                <p>&copy; {{ now()->year }} {{ config('site.name') }}</p>
                <a href="{{ route('home') }}" class="transition-colors hover:text-ink">View website</a>
            </div>
        </footer>
    </body>
</html>
