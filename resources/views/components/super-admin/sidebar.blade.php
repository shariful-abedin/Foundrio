{{-- Off-canvas below lg (opened by the top bar's menu button, or #sa-sidebar without JavaScript); fixed beside the content from lg. --}}
<aside
    id="sa-sidebar"
    data-sa-sidebar
    aria-label="Super Admin navigation"
    class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col lg:z-30"
>
    <div class="flex h-full flex-col overflow-hidden border-r border-line bg-white">
        <div class="flex h-14 shrink-0 items-center gap-3 border-b border-line px-3">
            <a href="{{ route('super-admin.dashboard') }}" class="flex min-w-0 grow items-center gap-3 rounded-xl">
                @if ($logoVersion)
                    <img src="{{ route('super-admin.settings.logo.show', ['v' => $logoVersion]) }}" alt="" class="size-9 shrink-0 rounded-lg bg-white object-contain p-1 ring-1 ring-line">
                @else
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-ink text-white" aria-hidden="true">
                        <svg viewBox="0 0 32 32" class="size-6" fill="none">
                            <path d="M11 25V8h12M11 16.5h8.5" stroke="currentColor" stroke-width="2.5" stroke-linecap="square" />
                            <rect x="21.5" y="21.5" width="3" height="3" fill="#c9a96b" />
                        </svg>
                    </span>
                @endif
                <span class="min-w-0 leading-tight">
                    <span class="block truncate font-display text-[0.95rem] font-semibold tracking-tight">{{ $companyName }}</span>
                    <span class="mt-0.5 inline-flex items-center gap-1.5 text-[0.7rem] font-semibold tracking-[0.12em] text-accent uppercase">
                        <span class="size-1.5 rounded-full bg-accent" aria-hidden="true"></span>Super Admin
                    </span>
                </span>
            </a>
            <a href="#" data-sa-menu-toggle class="flex size-9 items-center justify-center rounded-xl text-ink-3 transition hover:bg-ink/5 hover:text-ink lg:hidden">
                <x-super-admin.icon name="close" class="size-5" />
                <span class="sr-only">Close navigation</span>
            </a>
        </div>

        {{-- Pinned sections are plain links. Every other section is a dropdown (<details>)
             styled like a menu item; its pages hang beneath it on a guide line. The group
             holding the current page always opens, and super-admin.js remembers which
             other groups the viewer left open. --}}
        <nav class="grow overflow-y-auto px-2 pt-2 pb-3" aria-label="Super Admin">
            @foreach ($sections as $section)
                @if ($section['pinned'] ?? false)
                    <ul class="grid gap-0.5">
                        @foreach ($section['items'] as $item)
                            @php $isCurrent = request()->routeIs($item['active']); @endphp
                            <li>
                                <a
                                    href="{{ route($item['route']) }}"
                                    @if ($isCurrent) aria-current="page" @endif
                                    @class([
                                        'group flex min-h-9 items-center gap-3 rounded-lg px-3 text-sm font-medium transition duration-200',
                                        'bg-accent-soft text-ink' => $isCurrent,
                                        'text-ink-2 hover:bg-ink/5 hover:text-ink' => ! $isCurrent,
                                    ])
                                >
                                    <x-super-admin.icon :name="$item['icon']" @class(['size-[1.15rem] shrink-0 transition-colors', 'text-accent' => $isCurrent, 'text-ink-3 group-hover:text-ink-2' => ! $isCurrent]) />
                                    <span class="truncate">{{ $item['label'] }}</span>
                                    @if (($item['badge'] ?? 0) > 0)
                                        <span class="ml-auto inline-flex min-w-5 items-center justify-center rounded-full bg-accent px-1.5 text-[0.68rem] leading-5 font-semibold text-white tabular-nums">
                                            {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}<span class="sr-only"> {{ $item['badgeLabel'] ?? '' }}</span>
                                        </span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mx-3 my-2 h-px bg-line" aria-hidden="true"></div>
                @else
                    @php
                        $holdsCurrentPage = collect($section['items'])->contains(fn (array $item): bool => request()->routeIs($item['active']));
                        $sectionBadge = collect($section['items'])->sum(fn (array $item): int => $item['badge'] ?? 0);
                    @endphp
                    <details
                        data-sa-nav-group="{{ Str::slug($section['label']) }}"
                        @if ($holdsCurrentPage) data-sa-nav-current open @endif
                        class="group/section"
                    >
                        <summary @class([
                            'flex min-h-9 cursor-pointer items-center gap-3 rounded-lg px-3 text-sm font-medium transition duration-200 select-none hover:bg-ink/5',
                            'text-ink' => $holdsCurrentPage,
                            'text-ink-2 hover:text-ink' => ! $holdsCurrentPage,
                        ])>
                            <x-super-admin.icon :name="$section['icon']" @class(['size-[1.15rem] shrink-0', 'text-accent' => $holdsCurrentPage, 'text-ink-3' => ! $holdsCurrentPage]) />
                            <span class="grow truncate">{{ $section['label'] }}</span>
                            @if ($sectionBadge > 0)
                                {{-- Shown only while the group is closed, so a waiting item is never hidden. --}}
                                <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-accent px-1.5 text-[0.68rem] leading-5 font-semibold text-white tabular-nums group-open/section:hidden" aria-hidden="true">{{ $sectionBadge > 99 ? '99+' : $sectionBadge }}</span>
                            @endif
                            <x-icon name="chevron-down" class="size-4 shrink-0 text-ink-3 transition-transform duration-200 group-open/section:rotate-180" />
                        </summary>

                        <ul class="mt-0.5 mb-1.5 ml-[1.3rem] grid gap-0.5 border-l border-line pl-2.5">
                            @foreach ($section['items'] as $item)
                                @php $isCurrent = request()->routeIs($item['active']); @endphp
                                <li class="relative">
                                    @if ($isCurrent)
                                        {{-- Sits on the guide line, marking where you are. --}}
                                        <span class="absolute inset-y-1.5 -left-[11.5px] w-0.5 rounded-full bg-accent" aria-hidden="true"></span>
                                    @endif
                                    <a
                                        href="{{ route($item['route']) }}"
                                        @if ($isCurrent) aria-current="page" @endif
                                        @class([
                                            'flex min-h-8 items-center gap-2 rounded-md px-2.5 text-[0.8125rem] transition duration-200',
                                            'bg-accent-soft font-semibold text-ink' => $isCurrent,
                                            'font-medium text-ink-2 hover:bg-ink/5 hover:text-ink' => ! $isCurrent,
                                        ])
                                    >
                                        <span class="truncate">{{ $item['label'] }}</span>
                                        @if (($item['badge'] ?? 0) > 0)
                                            <span class="ml-auto inline-flex min-w-5 items-center justify-center rounded-full bg-accent px-1.5 text-[0.68rem] leading-5 font-semibold text-white tabular-nums">
                                                {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}<span class="sr-only"> {{ $item['badgeLabel'] ?? '' }}</span>
                                            </span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            @endforeach
        </nav>

        <div class="border-t border-line p-2">
            <a href="{{ route('admin.dashboard') }}" class="flex min-h-9 items-center gap-3 rounded-lg px-3 text-sm font-medium text-ink-2 transition hover:bg-ink/5 hover:text-ink">
                <x-super-admin.icon name="building" class="size-[1.15rem] shrink-0 text-ink-3" />
                <span>Admin workspace</span>
                <x-super-admin.icon name="external" class="ml-auto size-4 text-ink-3" />
            </a>
            <div class="mt-1.5 flex items-center gap-3 rounded-lg bg-ink/[0.03] p-2 ring-1 ring-line">
                <x-super-admin.avatar :user="$user" />
                <span class="min-w-0 leading-tight">
                    <span class="block truncate text-sm font-semibold">{{ $user->name }}</span>
                    <span class="block truncate text-xs text-ink-3">{{ $user->email }}</span>
                </span>
            </div>
        </div>
    </div>
</aside>
