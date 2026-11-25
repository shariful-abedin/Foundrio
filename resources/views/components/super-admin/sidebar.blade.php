{{-- Off-canvas below lg (opened by the top bar's menu button, or #sa-sidebar without JavaScript); fixed beside the content from lg. --}}
<aside
    id="sa-sidebar"
    data-sa-sidebar
    aria-label="Super Admin navigation"
    class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col p-3 lg:z-30"
>
    <div class="glass-strong flex h-full flex-col overflow-hidden rounded-3xl lg:glass">
        <div class="flex items-center gap-3 px-5 pt-5 pb-4">
            <a href="{{ route('super-admin.dashboard') }}" class="flex min-w-0 grow items-center gap-3 rounded-xl">
                @if ($logoVersion)
                    <img src="{{ route('super-admin.settings.logo.show', ['v' => $logoVersion]) }}" alt="" class="size-10 shrink-0 rounded-xl bg-white object-contain p-1 shadow-sm ring-1 ring-line">
                @else
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-ink text-white shadow-sm" aria-hidden="true">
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
            <a href="#" data-sa-menu-toggle class="flex size-9 items-center justify-center rounded-xl text-ink-3 transition hover:bg-white/70 hover:text-ink lg:hidden">
                <x-super-admin.icon name="close" class="size-5" />
                <span class="sr-only">Close navigation</span>
            </a>
        </div>

        <nav class="grow overflow-y-auto px-3 pb-4" aria-label="Super Admin">
            @foreach ($sections as $section)
                <p class="px-3 pt-4 pb-1.5 text-[0.68rem] font-semibold tracking-[0.14em] text-ink-3 uppercase">{{ $section['label'] }}</p>
                <ul class="grid gap-0.5">
                    @foreach ($section['items'] as $item)
                        @php $isCurrent = request()->routeIs($item['active']); @endphp
                        <li>
                            <a
                                href="{{ route($item['route']) }}"
                                @if ($isCurrent) aria-current="page" @endif
                                @class([
                                    'group relative flex min-h-10 items-center gap-3 rounded-xl px-3 text-sm font-medium transition duration-200',
                                    'bg-white text-ink shadow-[0_1px_2px_rgb(22_27_38/0.06),0_6px_16px_-8px_rgb(22_27_38/0.2)] ring-1 ring-white' => $isCurrent,
                                    'text-ink-2 hover:bg-white/60 hover:text-ink' => ! $isCurrent,
                                ])
                            >
                                @if ($isCurrent)
                                    <span class="absolute inset-y-2 left-0 w-0.75 rounded-full bg-accent" aria-hidden="true"></span>
                                @endif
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
            @endforeach
        </nav>

        <div class="border-t border-line p-3">
            <a href="{{ route('admin.dashboard') }}" class="flex min-h-10 items-center gap-3 rounded-xl px-3 text-sm font-medium text-ink-2 transition hover:bg-white/60 hover:text-ink">
                <x-super-admin.icon name="building" class="size-[1.15rem] shrink-0 text-ink-3" />
                <span>Admin workspace</span>
                <x-super-admin.icon name="external" class="ml-auto size-4 text-ink-3" />
            </a>
            <div class="mt-2 flex items-center gap-3 rounded-2xl bg-white/55 p-2.5 ring-1 ring-white/70">
                <x-super-admin.avatar :user="$user" />
                <span class="min-w-0 leading-tight">
                    <span class="block truncate text-sm font-semibold">{{ $user->name }}</span>
                    <span class="block truncate text-xs text-ink-3">{{ $user->email }}</span>
                </span>
            </div>
        </div>
    </div>
</aside>
