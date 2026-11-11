@php
    [$taglineLead, $taglineAccent] = array_pad(explode(' ', config('site.tagline'), 2), 2, '');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scheme-dark">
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
    <body class="min-h-svh bg-ink text-paper">
        <a href="#main" class="skip-link">Skip to main content</a>

        {{-- Full-bleed photograph behind every sign-in screen. --}}
        <div class="fixed inset-0 overflow-hidden" aria-hidden="true">
            <x-picture
                name="hero-architecture"
                sizes="100vw"
                loading="eager"
                fetchpriority="high"
                class="auth-backdrop h-full w-full"
                img-class="h-full w-full object-cover object-center"
            />
            <div class="absolute inset-0 bg-ink/75 lg:bg-transparent lg:bg-linear-to-r lg:from-ink/90 lg:via-ink/65 lg:to-ink/45"></div>
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_72%_45%,rgb(184_153_106/0.16),transparent_60%)]"></div>
            <div class="container-site absolute inset-0">
                <div class="grid-lines h-full w-full"></div>
            </div>
        </div>

        <div class="relative flex min-h-svh flex-col">
            <header class="container-site flex items-center justify-between gap-6 py-6 lg:py-8">
                <a href="{{ route('home') }}" class="auth-enter" aria-label="{{ config('site.name') }} — home">
                    <x-site.logo />
                </a>
                <a href="{{ route('home') }}" class="auth-enter link-arrow text-paper/75 transition-colors hover:text-paper">
                    <span>Website</span>
                    <x-icon name="arrow-up-right" class="size-4 text-brass" />
                </a>
            </header>

            <main id="main" tabindex="-1" class="container-site grid flex-1 items-center gap-12 py-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,30rem)] lg:gap-20 lg:py-10">
                <div class="hidden max-w-xl lg:block">
                    <p class="auth-enter eyebrow text-brass" data-reveal-delay="1">{{ config('site.descriptor') }}</p>
                    <p class="auth-enter mt-8 font-display text-[clamp(3rem,5.5vw,5.5rem)] leading-[0.95] font-medium tracking-[-0.035em] uppercase" data-reveal-delay="2">
                        {{ $taglineLead }}
                        @if ($taglineAccent !== '')
                            <span class="heading-accent text-stone">{{ $taglineAccent }}</span>
                        @endif
                    </p>
                    <p class="auth-enter mt-8 max-w-md leading-relaxed text-paper/70" data-reveal-delay="3">{{ config('site.description') }}</p>
                </div>

                {{-- A see-through, frosted card: the photograph shows through behind the form. --}}
                <div class="auth-card auth-enter relative mx-auto w-full max-w-lg border border-paper/12 bg-ink/55 p-7 shadow-[0_40px_80px_-40px_rgb(0_0_0/0.8)] backdrop-blur-md sm:p-10 lg:max-w-none lg:backdrop-blur-xl" data-reveal-delay="2">
                    @yield('content')
                </div>
            </main>

            <footer class="container-site py-6 text-xs text-paper/45">
                <p>&copy; {{ now()->year }} {{ config('site.name') }}. All rights reserved.</p>
            </footer>
        </div>
    </body>
</html>
