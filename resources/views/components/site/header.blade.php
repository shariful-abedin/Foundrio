@php
    $home = route('home');
    $navigation = collect(config('site.navigation'))->map(fn (array $item): array => [
        ...$item,
        'href' => isset($item['route']) ? route($item['route']) : $home.'#'.$item['anchor'],
        'is_current' => isset($item['route']) && request()->routeIs($item['active'] ?? $item['route']),
    ]);
    $company = app(\App\Support\FoundrioData::class)->company();
    $email = $company['emails'][0] ?? null;
    $startProject = route('project-inquiry.create');
@endphp

{{-- The mobile menu sits outside <header>: the header gains a backdrop-filter
     when scrolled, which would otherwise trap the fixed menu inside it. --}}
<div data-site-nav>
    <header class="site-header fixed inset-x-0 top-0 z-50 border-b border-transparent text-paper transition-[background-color,border-color,box-shadow] duration-500" data-site-header>
        <div class="container-site relative z-10 flex h-16 items-center justify-between gap-6 lg:h-19">
            <a href="{{ $home }}#top" class="shrink-0" aria-label="{{ config('site.name') }} — home">
                <x-site.logo />
            </a>

            <nav aria-label="Primary" class="hidden lg:block">
                <ul class="flex items-center xl:gap-1">
                    @foreach ($navigation as $item)
                        <li>
                            <a href="{{ $item['href'] }}" class="nav-link" data-nav-link="{{ $item['anchor'] }}" @if ($item['is_current']) aria-current="page" @endif>{{ $item['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="flex items-center gap-2">
                <x-button :href="$startProject" variant="light" class="min-h-11! px-5! max-sm:hidden lg:max-xl:hidden">Start a Project</x-button>

                <button
                    type="button"
                    class="-mr-2 inline-flex size-11 flex-col items-center justify-center gap-1.5 lg:hidden"
                    aria-expanded="false"
                    aria-controls="mobile-menu"
                    data-menu-toggle
                >
                    <span class="sr-only" data-menu-label>Open menu</span>
                    <span class="menu-toggle-line menu-toggle-line-top" aria-hidden="true"></span>
                    <span class="menu-toggle-line menu-toggle-line-bottom" aria-hidden="true"></span>
                </button>
            </div>
        </div>
    </header>

    <div id="mobile-menu" class="mobile-menu fixed inset-0 z-40 overflow-y-auto bg-ink text-paper lg:hidden" data-mobile-menu>
        <div class="container-site flex min-h-full flex-col pt-24 pb-10">
            <nav aria-label="Mobile">
                <ol class="border-t border-paper/10">
                    @foreach ($navigation as $item)
                        <li class="mobile-menu-item border-b border-paper/10" data-menu-item>
                            <a href="{{ $item['href'] }}" class="group flex items-baseline gap-5 py-4 text-paper/80 transition-colors hover:text-paper aria-[current=page]:text-paper aria-[current=true]:text-paper" data-nav-link="{{ $item['anchor'] }}" @if ($item['is_current']) aria-current="page" @endif>
                                <span class="font-display text-xs text-brass">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="font-display text-[clamp(1.75rem,7vw,2.75rem)] leading-tight font-medium tracking-tight">{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            </nav>

            <div class="mobile-menu-item mt-auto grid gap-6 pt-12 sm:grid-cols-2 sm:items-end" data-menu-item>
                <dl class="grid gap-3 text-sm text-paper/70">
                    @if ($email)
                        <div>
                            <dt class="sr-only">Email</dt>
                            <dd><a href="mailto:{{ $email }}" class="hover:text-paper">{{ $email }}</a></dd>
                        </div>
                    @endif
                    @if ($company['phone'])
                        <div>
                            <dt class="sr-only">Phone</dt>
                            <dd><a href="tel:{{ $company['phoneInternational'] }}" class="hover:text-paper">{{ $company['phone'] }}</a></dd>
                        </div>
                    @endif
                </dl>
                <x-button :href="$startProject" variant="primary" class="w-full sm:w-auto sm:justify-self-end">Start a Project</x-button>
            </div>
        </div>
    </div>
</div>
