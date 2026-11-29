@props([
    'user',
    'title',
    'unreadNotifications' => 0,
])

<header data-sa-topbar class="sticky top-0 z-30 border-b border-line bg-white">
    <div class="flex h-14 items-center gap-3 px-3 sm:px-4">
        <a href="#sa-sidebar" data-sa-menu-toggle aria-controls="sa-sidebar" aria-expanded="false" class="flex size-10 items-center justify-center rounded-lg text-ink-2 transition hover:bg-ink/5 hover:text-ink lg:hidden">
            <x-super-admin.icon name="menu" class="size-5" />
            <span class="sr-only">Open navigation</span>
        </a>

        <nav aria-label="Breadcrumb" class="min-w-0 grow">
            <ol class="flex items-center gap-2 text-sm">
                <li class="hidden sm:block">
                    <a href="{{ route('super-admin.dashboard') }}" class="text-ink-3 transition-colors hover:text-ink">Super Admin</a>
                </li>
                <li class="hidden text-ink-3/60 sm:block" aria-hidden="true">/</li>
                <li class="truncate font-semibold text-ink" aria-current="page">{{ $title }}</li>
            </ol>
        </nav>

        <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
            <a href="{{ route('super-admin.reports.index') }}" class="hidden h-10 items-center gap-2 rounded-lg px-3 text-sm font-medium text-ink-2 transition hover:bg-ink/5 hover:text-ink md:inline-flex">
                <x-super-admin.icon name="chart" class="size-4.5 text-ink-3" />
                Reports
            </a>

            <a href="{{ route('super-admin.notifications.index') }}" class="relative flex size-10 items-center justify-center rounded-lg text-ink-2 transition hover:bg-ink/5 hover:text-ink">
                <x-super-admin.icon name="bell" class="size-5" />
                <span class="sr-only">Notifications{{ $unreadNotifications > 0 ? ', '.$unreadNotifications.' unread' : '' }}</span>
                @if ($unreadNotifications > 0)
                    <span class="absolute top-1.5 right-1.5 inline-flex min-w-4.5 items-center justify-center rounded-full bg-danger px-1 text-[0.6rem] leading-4.5 font-semibold text-white tabular-nums ring-2 ring-white" aria-hidden="true">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>
                @endif
            </a>

            <details data-menu class="relative">
                <summary class="flex cursor-pointer items-center gap-2.5 rounded-lg py-1 pr-2 pl-1 transition hover:bg-ink/5">
                    <x-super-admin.avatar :user="$user" />
                    <span class="hidden text-left leading-tight xl:block">
                        <span class="block text-sm font-semibold">{{ $user->name }}</span>
                        <span class="block text-xs text-ink-3">{{ $user->role->label() }}</span>
                    </span>
                    <x-icon name="chevron-down" class="sa-chevron hidden size-4 text-ink-3 transition-transform xl:block" />
                    <span class="sr-only xl:hidden">Account menu for {{ $user->name }}</span>
                </summary>

                <div class="absolute right-0 mt-2 w-64 origin-top-right animate-rise rounded-xl border border-line bg-white p-2 shadow-[var(--shadow-float)]" role="menu">
                    <div class="px-3 py-2.5">
                        <p class="truncate text-sm font-semibold">{{ $user->name }}</p>
                        <p class="truncate text-xs text-ink-3">{{ $user->email }}</p>
                        @if ($user->isOriginalSuperAdmin())
                            <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-accent-soft px-2 py-0.5 text-[0.68rem] font-semibold text-accent-strong">
                                <x-super-admin.icon name="lock" class="size-3" />Protected original account
                            </p>
                        @endif
                    </div>
                    <div class="my-1 h-px bg-line"></div>
                    <a role="menuitem" href="{{ route('workspace.profile.show') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-ink-2 transition hover:bg-ink/5 hover:text-ink">
                        <x-icon name="user" class="size-4.5 text-ink-3" />Profile, password & 2FA
                    </a>
                    <a role="menuitem" href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-ink-2 transition hover:bg-ink/5 hover:text-ink">
                        <x-super-admin.icon name="building" class="size-4.5 text-ink-3" />Admin workspace
                    </a>
                    <a role="menuitem" href="{{ route('home') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-ink-2 transition hover:bg-ink/5 hover:text-ink">
                        <x-icon name="arrow-up-right" class="size-4.5 text-ink-3" />View website
                    </a>
                    <div class="my-1 h-px bg-line"></div>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" role="menuitem" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-danger transition hover:bg-danger-soft">
                            <x-super-admin.icon name="logout" class="size-4.5" />Sign out
                        </button>
                    </form>
                </div>
            </details>
        </div>
    </div>
</header>
