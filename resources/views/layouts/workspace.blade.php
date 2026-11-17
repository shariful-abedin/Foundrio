<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} — {{ config('site.name') }} Workspace</title>
        <meta name="robots" content="noindex, nofollow">
        <meta name="theme-color" content="{{ config('site.theme_color') }}">

        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        @fonts
        @vite(['resources/css/app.css', 'resources/js/portal.js'])
    </head>
    @php
        $isAdminPanel = (bool) auth()->user()?->hasAdministrativeRole();
        // Counted once for both the sidebar badge and the top bar bell.
        $unreadNotifications = auth()->user()->unreadNotifications()->count();
    @endphp
    {{-- data-panel marks which panel this is; any data-panel switches on the workspace light theme (app.css). --}}
    <body class="min-h-screen bg-ink text-paper" data-panel="{{ $isAdminPanel ? 'admin' : 'employee' }}">
        <a href="#main" class="skip-link">Skip to main content</a>

        <div class="min-h-screen lg:grid lg:grid-cols-[17rem_minmax(0,1fr)]">
            <x-workspace.sidebar :user="auth()->user()" :unread-notifications="$unreadNotifications" />

            <div class="flex min-h-screen min-w-0 flex-col lg:min-h-0">
                <x-workspace.topbar :user="auth()->user()" :title="$title" :unread-notifications="$unreadNotifications" />

                <main id="main" tabindex="-1" class="grow px-5 py-8 sm:px-8 sm:py-10 lg:px-12 lg:py-12 admin:lg:px-10 admin:lg:py-9">
                    @if (session('status'))
                        <x-form.alert tone="dark" class="mb-8">{{ session('status') }}</x-form.alert>
                    @endif

                    @if ($errors->any())
                        <x-form.alert type="error" tone="dark" class="mb-8">{{ __('The action was not completed. Check the highlighted field and try again.') }}</x-form.alert>
                    @endif

                    @yield('content')
                </main>

                <footer class="border-t border-paper/10">
                    <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-5 text-sm text-paper/50 sm:px-8 lg:px-12 admin:lg:px-10">
                        <p>&copy; {{ now()->year }} {{ config('site.name') }}</p>
                        <a href="{{ route('home') }}" class="link-arrow text-paper/60 transition-colors hover:text-paper">
                            <span>View website</span>
                            <x-icon name="arrow-up-right" class="size-4 text-brass" />
                        </a>
                    </div>
                </footer>
            </div>
        </div>
    </body>
</html>
