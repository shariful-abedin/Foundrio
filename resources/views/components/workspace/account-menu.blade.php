@props([
    'user',
    // Which edge the panel is anchored to: "right" in the top bar, "left" in the sidebar.
    'align' => 'right',
    // Shows the name and role beside the avatar from this breakpoint up.
    'labelFrom' => 'xl',
])

{{-- The account menu: the same pattern as the Super Admin panel's top bar.
     Signing out lives inside this menu instead of a bare button, next to the
     profile and website links. Built on <details>, so it still opens without
     JavaScript; portal.js only adds "close on outside click or Escape". --}}
<details data-menu {{ $attributes->class('relative') }}>
    <summary class="flex cursor-pointer items-center gap-2.5 rounded-lg py-1 pr-2 pl-1 transition-colors hover:bg-paper/5">
        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brass/12 font-display text-sm font-semibold text-brass" aria-hidden="true">{{ $user->initials() }}</span>
        <span @class(['leading-tight', 'hidden '.$labelFrom.':block' => $labelFrom !== 'always'])>
            <span class="block text-sm font-semibold text-paper">{{ $user->name }}</span>
            <span class="block text-xs text-paper/60">{{ $user->role->label() }}</span>
        </span>
        <x-icon name="chevron-down" @class(['menu-chevron size-4 text-paper/50 transition-transform', 'hidden '.$labelFrom.':block' => $labelFrom !== 'always']) />
        <span @class(['sr-only', $labelFrom.':hidden' => $labelFrom !== 'always'])>Account menu for {{ $user->name }}</span>
    </summary>

    <div
        @class([
            'absolute top-full z-40 mt-2 w-64 rounded-xl border border-paper/10 bg-charcoal p-2 shadow-card-raised',
            'right-0 origin-top-right' => $align === 'right',
            'left-0 origin-top-left' => $align === 'left',
        ])
        role="menu"
    >
        <div class="px-3 py-2.5">
            <p class="truncate text-sm font-semibold text-paper">{{ $user->name }}</p>
            <p class="truncate text-xs text-paper/60">{{ $user->email }}</p>
        </div>

        <div class="my-1 h-px bg-paper/10"></div>

        <a role="menuitem" href="{{ route('workspace.profile.show') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-paper/75 transition-colors hover:bg-paper/5 hover:text-paper">
            <x-icon name="user" class="size-4.5 text-paper/45" />Profile, password &amp; 2FA
        </a>
        <a role="menuitem" href="{{ route('workspace.notifications.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-paper/75 transition-colors hover:bg-paper/5 hover:text-paper">
            <x-icon name="bell" class="size-4.5 text-paper/45" />Notifications
        </a>
        <a role="menuitem" href="{{ route('home') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-paper/75 transition-colors hover:bg-paper/5 hover:text-paper">
            <x-icon name="arrow-up-right" class="size-4.5 text-paper/45" />View website
        </a>

        <div class="my-1 h-px bg-paper/10"></div>

        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" role="menuitem" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-red-300 transition-colors hover:bg-red-400/10">
                <x-icon name="logout" class="size-4.5" />Logout
            </button>
        </form>
    </div>
</details>
