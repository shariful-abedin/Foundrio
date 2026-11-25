@props([
    'action',
    // Whether any filter is applied (shows the reset link).
    'active' => false,
    'search' => null,
    'searchLabel' => 'Search',
    'searchPlaceholder' => 'Search…',
])

<form method="GET" action="{{ $action }}" role="search" {{ $attributes->class(['glass flex flex-col gap-3 rounded-2xl p-3 lg:flex-row lg:items-end']) }}>
    @if ($search !== false)
        <div class="relative grow">
            <label for="filter-search" class="sr-only">{{ $searchLabel }}</label>
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-3" />
            <input
                id="filter-search"
                type="search"
                name="search"
                value="{{ $search }}"
                maxlength="100"
                placeholder="{{ $searchPlaceholder }}"
                class="block h-10 w-full rounded-xl border border-line-strong bg-white/85 pr-3 pl-9 text-sm text-ink transition placeholder:text-ink-3/70 hover:border-ink/25 focus:border-accent focus:bg-white focus:ring-3 focus:ring-accent/15 focus:outline-none"
            >
        </div>
    @endif

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:flex lg:items-end">
        {{ $slot }}
    </div>

    <div class="flex shrink-0 items-center gap-2">
        <x-super-admin.button type="submit" variant="secondary" icon="filter">Apply</x-super-admin.button>
        @if ($active)
            <x-super-admin.button :href="$action" variant="ghost">Reset</x-super-admin.button>
        @endif
    </div>
</form>
