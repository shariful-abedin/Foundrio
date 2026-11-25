<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} — Super Admin · {{ config('site.name') }}</title>
        <meta name="robots" content="noindex, nofollow">
        <meta name="theme-color" content="#e8eaee">

        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        @fonts
        @vite(['resources/css/super-admin.css', 'resources/js/super-admin.js'])
    </head>
    @php
        /** @var \App\Models\User $superAdmin */
        $superAdmin = auth()->user();
        // Counted once for the sidebar badge and the top bar bell.
        $unreadNotifications = $superAdmin->unreadNotifications()->count();
    @endphp
    <body class="min-h-screen" data-console="super-admin">
        <a href="#main" class="skip-link">Skip to main content</a>

        <div data-sa-backdrop hidden class="fixed inset-0 z-40 bg-ink/25 backdrop-blur-[2px] lg:hidden"></div>

        <x-super-admin.sidebar :user="$superAdmin" :unread-notifications="$unreadNotifications" />

        <div class="flex min-h-screen flex-col lg:pl-72">
            <x-super-admin.topbar :user="$superAdmin" :title="$title" :unread-notifications="$unreadNotifications" />

            <main id="main" tabindex="-1" class="grow px-3 pt-6 pb-16 outline-none sm:px-4 lg:px-6">
                <div class="mx-auto w-full max-w-[96rem]">
                    @if (session('status'))
                        <x-super-admin.alert class="mb-6">{{ session('status') }}</x-super-admin.alert>
                    @endif

                    @if ($errors->any())
                        <x-super-admin.alert type="error" class="mb-6">
                            {{ $errors->count() === 1 ? $errors->first() : __('The action was not completed. Check the highlighted fields and try again.') }}
                        </x-super-admin.alert>
                    @endif

                    @yield('content')
                </div>
            </main>

            <footer class="px-3 pb-6 sm:px-4 lg:px-6">
                <div class="mx-auto flex w-full max-w-[96rem] flex-wrap items-center justify-between gap-3 px-2 text-xs text-ink-3">
                    <p>&copy; {{ now()->year }} {{ config('site.name') }} · Super Admin console</p>
                    <p class="inline-flex items-center gap-1.5"><x-super-admin.icon name="lock" class="size-3.5" />Every sensitive action is recorded in the audit log.</p>
                </div>
            </footer>
        </div>
    </body>
</html>
