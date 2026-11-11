{{-- Default paginator view (AppServiceProvider). Colours follow the surrounding text, so it suits light and dark sections. --}}
@if ($paginator->hasPages())
    {{-- Not __('Pagination'): on case-insensitive file systems that key loads the whole lang/en/pagination.php array. --}}
    <nav aria-label="Pagination" class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm opacity-65">
            {{ __('Showing :first to :last of :total', ['first' => $paginator->firstItem(), 'last' => $paginator->lastItem(), 'total' => $paginator->total()]) }}
        </p>

        <ul class="flex flex-wrap items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="inline-flex size-10 items-center justify-center border border-current/10 opacity-35 admin:rounded-lg admin:bg-charcoal" aria-disabled="true">
                        <x-icon name="arrow-left" class="size-4" />
                        <span class="sr-only">{{ __('Previous page') }}</span>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex size-10 items-center justify-center border border-current/20 transition-colors hover:border-brass hover:text-brass admin:rounded-lg admin:bg-charcoal">
                        <x-icon name="arrow-left" class="size-4" />
                        <span class="sr-only">{{ __('Previous page') }}</span>
                    </a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="inline-flex size-10 items-center justify-center opacity-50">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex size-10 items-center justify-center border border-brass text-sm text-brass tabular-nums admin:rounded-lg admin:bg-charcoal">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="inline-flex size-10 items-center justify-center border border-current/20 text-sm tabular-nums transition-colors hover:border-brass hover:text-brass admin:rounded-lg admin:bg-charcoal" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex size-10 items-center justify-center border border-current/20 transition-colors hover:border-brass hover:text-brass admin:rounded-lg admin:bg-charcoal">
                        <x-icon name="arrow-right" class="size-4" />
                        <span class="sr-only">{{ __('Next page') }}</span>
                    </a>
                @else
                    <span class="inline-flex size-10 items-center justify-center border border-current/10 opacity-35 admin:rounded-lg admin:bg-charcoal" aria-disabled="true">
                        <x-icon name="arrow-right" class="size-4" />
                        <span class="sr-only">{{ __('Next page') }}</span>
                    </span>
                @endif
            </li>
        </ul>
    </nav>
@endif
