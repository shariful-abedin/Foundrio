{{-- Paginator view for the Super Admin panel: $items->links('super-admin.partials.pagination'). --}}
@if ($paginator->hasPages())
    <nav aria-label="Pagination" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-ink-3">
            {{ __('Showing :first–:last of :total', ['first' => $paginator->firstItem(), 'last' => $paginator->lastItem(), 'total' => $paginator->total()]) }}
        </p>

        <ul class="flex flex-wrap items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="flex size-9 items-center justify-center rounded-xl text-ink-3/50" aria-disabled="true">
                        <x-icon name="arrow-left" class="size-4" /><span class="sr-only">Previous page</span>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="flex size-9 items-center justify-center rounded-xl bg-white/70 text-ink-2 ring-1 ring-line transition hover:bg-white hover:text-ink">
                        <x-icon name="arrow-left" class="size-4" /><span class="sr-only">Previous page</span>
                    </a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="flex size-9 items-center justify-center text-sm text-ink-3">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="flex size-9 items-center justify-center rounded-xl bg-ink text-sm font-semibold text-white tabular-nums">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="flex size-9 items-center justify-center rounded-xl text-sm text-ink-2 tabular-nums transition hover:bg-white/80 hover:text-ink" aria-label="Go to page {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="flex size-9 items-center justify-center rounded-xl bg-white/70 text-ink-2 ring-1 ring-line transition hover:bg-white hover:text-ink">
                        <x-icon name="arrow-right" class="size-4" /><span class="sr-only">Next page</span>
                    </a>
                @else
                    <span class="flex size-9 items-center justify-center rounded-xl text-ink-3/50" aria-disabled="true">
                        <x-icon name="arrow-right" class="size-4" /><span class="sr-only">Next page</span>
                    </span>
                @endif
            </li>
        </ul>
    </nav>
@endif
