@props([
    // Activity log entries, with `user` eager loaded when showUser is true.
    'entries',
    'showUser' => true,
])

@if ($entries->isEmpty())
    <p {{ $attributes->class('text-sm text-paper/55') }}>No activity recorded yet.</p>
@else
    <ol {{ $attributes->class('grid gap-4') }}>
        @foreach ($entries as $entry)
            <li class="grid grid-cols-[auto_minmax(0,1fr)] gap-3 text-sm">
                <span class="mt-1.5 size-1.5 rounded-full bg-brass" aria-hidden="true"></span>
                <div class="min-w-0">
                    <p class="break-words text-paper/85">
                        @if ($showUser)
                            <span class="font-medium text-paper">{{ $entry->user?->name ?? 'System' }}</span> —
                        @endif
                        {{ $entry->description }}
                    </p>
                    <p class="mt-1 text-xs text-paper/50">
                        <time datetime="{{ $entry->created_at->toIso8601String() }}" title="{{ $entry->created_at->format('j M Y, g:i a') }}">{{ $entry->created_at->diffForHumans() }}</time>
                    </p>
                </div>
            </li>
        @endforeach
    </ol>
@endif
