<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="no-js">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <script nonce="{{ Vite::cspNonce() }}">document.documentElement.classList.replace('no-js', 'js');</script>

        <x-site.seo
            :title="$title ?? config('site.name')"
            :description="$description ?? config('site.description')"
        />

        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        @stack('preloads')
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen">
        <a href="#main" class="skip-link">Skip to main content</a>

        <x-site.header />

        <main id="main" tabindex="-1">
            @yield('content')
        </main>

        <x-site.footer />
    </body>
</html>
