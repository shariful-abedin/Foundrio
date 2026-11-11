{{-- Below lg the sidebar is a top bar: logo and sign-out on one row, the navigation scrolling beneath.
     `admin:` classes restyle it for the admin panel's light theme; the employee panel ignores them. --}}
<aside class="grid grid-cols-[minmax(0,1fr)_auto] border-b border-paper/10 bg-charcoal lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col lg:border-r lg:border-b-0">
    <div class="flex h-16 items-center px-5 sm:px-8 lg:h-20 lg:px-7 admin:lg:h-16 admin:lg:border-b admin:lg:border-paper/10 admin:lg:px-6">
        <a href="{{ route($homeRoute()) }}" class="flex items-center gap-3" aria-label="{{ config('site.name') }} workspace — dashboard">
            <x-site.logo />
        </a>
    </div>

    <nav aria-label="Workspace" class="col-span-2 flex gap-1 overflow-x-auto border-t border-paper/10 px-2 sm:px-5 lg:mt-2 lg:flex-col lg:gap-6 lg:overflow-y-auto lg:border-t-0 lg:px-4 lg:pb-6 admin:lg:mt-0 admin:lg:gap-5 admin:lg:pt-5" data-workspace-nav>
        @foreach ($sections as $section)
            <div class="contents lg:block">
                <p class="hidden px-3 pb-2 text-[0.65rem] font-medium tracking-[0.24em] text-paper/45 uppercase lg:block admin:font-semibold admin:tracking-[0.14em] admin:text-paper/65">{{ $section['label'] }}</p>
                <ul class="contents lg:flex lg:flex-col lg:gap-0.5 admin:lg:gap-1">
                    @foreach ($section['items'] as $item)
                        <li>
                            <a
                                href="{{ route($item['route']) }}"
                                @if (request()->routeIs($item['active'])) aria-current="page" @endif
                                class="group flex min-h-12 items-center gap-3 border-b-2 border-transparent px-3 text-sm font-medium whitespace-nowrap text-paper/65 transition-colors hover:text-paper aria-[current=page]:border-brass aria-[current=page]:text-paper lg:min-h-11 lg:border-b-0 lg:border-l-2 lg:px-4 lg:aria-[current=page]:bg-paper/5 admin:text-paper/70 admin:aria-[current=page]:font-semibold admin:aria-[current=page]:text-brass admin:lg:min-h-10 admin:lg:rounded-lg admin:lg:border-l-0 admin:lg:px-3 admin:lg:hover:bg-paper/4 admin:lg:aria-[current=page]:bg-brass/10"
                            >
                                <x-icon :name="$item['icon']" class="size-4.5 shrink-0 text-brass admin:text-paper/45 admin:group-hover:text-paper/70 admin:group-aria-[current=page]:text-brass" />
                                <span>{{ $item['label'] }}</span>
                                @if (($item['badge'] ?? 0) > 0)
                                    <span class="ml-auto inline-flex min-w-5 items-center justify-center bg-brass px-1.5 text-[0.68rem] font-semibold text-ink tabular-nums admin:rounded-full admin:bg-red-600 admin:leading-5 admin:text-white">
                                        {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}<span class="sr-only"> unread</span>
                                    </span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div class="col-start-2 row-start-1 flex items-center gap-4 pr-3 sm:pr-6 lg:mt-auto lg:block lg:border-t lg:border-paper/10 lg:p-6 admin:lg:p-4">
        <a href="{{ route('workspace.profile.show') }}" class="hidden items-center gap-3 lg:flex admin:lg:rounded-lg admin:lg:p-2 admin:lg:transition-colors admin:lg:hover:bg-paper/4">
            <span class="flex size-10 shrink-0 items-center justify-center border border-paper/25 font-display text-sm font-medium admin:rounded-full admin:border-transparent admin:bg-brass/12 admin:font-semibold admin:text-brass" aria-hidden="true">{{ $user->initials() }}</span>
            <span class="min-w-0 leading-tight">
                <span class="block truncate text-sm font-medium admin:font-semibold">{{ $user->name }}</span>
                <span class="mt-1 block text-[0.68rem] tracking-[0.2em] text-paper/55 uppercase admin:mt-0.5 admin:text-xs admin:tracking-normal admin:normal-case">{{ $user->role->label() }}</span>
            </span>
        </a>

        <form method="POST" action="{{ route('admin.logout') }}" class="lg:mt-5 admin:lg:mt-2">
            @csrf
            <button type="submit" class="flex min-h-11 items-center gap-3 px-2 text-sm font-medium text-paper/70 transition-colors hover:text-paper lg:w-full lg:border lg:border-paper/15 lg:px-4 lg:hover:border-brass admin:lg:min-h-10 admin:lg:rounded-lg admin:lg:border-transparent admin:lg:px-3 admin:lg:hover:border-transparent admin:lg:hover:bg-paper/4">
                <x-icon name="logout" class="size-4.5 shrink-0 text-brass admin:text-paper/45" />
                Logout
            </button>
        </form>
    </div>
</aside>
