<header class="sticky top-0 z-30 hidden border-b border-paper/10 bg-charcoal/90 backdrop-blur-md lg:block">
    <div class="flex h-16 items-center justify-between gap-6 px-10">
        <nav aria-label="Breadcrumb" class="min-w-0">
            <ol class="flex items-center gap-2 text-sm">
                <li>
                    <a href="{{ route($homeRoute()) }}" class="text-paper/60 transition-colors hover:text-paper">{{ $panelName() }}</a>
                </li>
                <li class="text-paper/30" aria-hidden="true">/</li>
                <li class="truncate font-semibold text-paper" aria-current="page">{{ $title }}</li>
            </ol>
        </nav>

        <div class="flex shrink-0 items-center gap-3">
            <a
                href="{{ route('workspace.notifications.index') }}"
                class="relative flex size-10 items-center justify-center rounded-lg border border-paper/10 bg-charcoal text-paper/70 transition-colors hover:border-brass/50 hover:text-paper"
            >
                <x-icon name="bell" class="size-5" />
                <span class="sr-only">Notifications{{ $unreadNotifications > 0 ? ', '.$unreadNotifications.' unread' : '' }}</span>
                @if ($unreadNotifications > 0)
                    <span class="absolute -top-1.5 -right-1.5 inline-flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[0.65rem] leading-5 font-semibold text-white tabular-nums ring-2 ring-charcoal" aria-hidden="true">
                        {{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}
                    </span>
                @endif
            </a>

            <a href="{{ route('workspace.profile.show') }}" class="flex items-center gap-3 rounded-lg py-1 pr-2 pl-1 transition-colors hover:bg-paper/4">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brass/12 font-display text-sm font-semibold text-brass" aria-hidden="true">{{ $user->initials() }}</span>
                <span class="hidden leading-tight xl:block">
                    <span class="block text-sm font-semibold text-paper">{{ $user->name }}</span>
                    <span class="block text-xs text-paper/60">{{ $user->role->label() }}</span>
                </span>
                <span class="sr-only xl:hidden">{{ $user->name }}, my profile</span>
            </a>
        </div>
    </div>
</header>
