@php
    [$taglineLead, $taglineAccent] = array_pad(explode(' ', config('site.tagline'), 2), 2, '');

    // The sign-in pages show the photograph behind the whole page, the form
    // side included; other pages keep it in the side panel only.
    $fullPagePhoto ??= false;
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
    <body class="min-h-screen">
        <a href="#main" class="skip-link">Skip to main content</a>

        @if ($fullPagePhoto)
            <div class="fixed inset-0 bg-ink" aria-hidden="true">
                <x-picture
                    name="hero-architecture"
                    sizes="100vw"
                    loading="eager"
                    class="h-full w-full"
                    img-class="h-full w-full object-cover object-center"
                />
            </div>
        @endif

        <div class="relative grid min-h-screen lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)]">
            <aside @class(['relative isolate flex flex-col overflow-hidden text-paper', 'bg-ink' => ! $fullPagePhoto])>
                <div class="absolute inset-0 -z-10" aria-hidden="true">
                    @if ($fullPagePhoto)
                        {{-- Same tone as the photograph at 40% opacity on ink below. --}}
                        <div class="absolute inset-0 bg-ink/60"></div>
                    @else
                        <x-picture
                            name="hero-architecture"
                            sizes="(min-width: 64rem) 52vw, 100vw"
                            loading="eager"
                            class="h-full w-full opacity-40"
                            img-class="h-full w-full object-cover"
                        />
                    @endif
                    <div class="absolute inset-0 bg-linear-to-t from-ink via-ink/75 to-ink/40 lg:via-ink/60 lg:to-ink/30"></div>
                    <div class="grid-lines absolute inset-0"></div>
                </div>

                <div class="flex items-center justify-between gap-6 px-5 pt-6 sm:px-10 lg:px-14 lg:pt-10">
                    <a href="{{ route('home') }}" aria-label="{{ config('site.name') }} — home">
                        <x-site.logo />
                    </a>
                    <a href="{{ route('home') }}" class="link-arrow text-paper/75 transition-colors hover:text-paper">
                        <span>Website</span>
                        <x-icon name="arrow-up-right" class="size-4 text-brass" />
                    </a>
                </div>

                <div class="px-5 pt-10 pb-8 sm:px-10 lg:mt-auto lg:px-14 lg:pt-16 lg:pb-14">
                    <p class="eyebrow text-brass">{{ config('site.descriptor') }}</p>
                    <p class="mt-8 hidden font-display text-[clamp(2.75rem,5vw,5rem)] leading-[0.95] font-medium tracking-[-0.035em] uppercase lg:block">
                        {{ $taglineLead }}
                        @if ($taglineAccent !== '')
                            <span class="heading-accent text-stone">{{ $taglineAccent }}</span>
                        @endif
                    </p>
                    <p class="mt-8 hidden max-w-md leading-relaxed text-paper/70 lg:block">{{ config('site.description') }}</p>
                    <p class="mt-12 hidden text-xs text-paper/45 lg:block">&copy; {{ now()->year }} {{ config('site.name') }}. All rights reserved.</p>
                </div>
            </aside>

            <main id="main" tabindex="-1" @class([
                'flex justify-center px-5 py-12 sm:px-10 sm:py-16 lg:items-center lg:px-16 lg:py-20',
                // A light wash instead of the solid page colour keeps the dark form text readable over the photograph.
                'bg-paper/75 backdrop-blur-[2px]' => $fullPagePhoto,
            ])>
                <div class="w-full max-w-md">
                    @yield('content')
                </div>
            </main>
        </div>
    </body>
</html>
