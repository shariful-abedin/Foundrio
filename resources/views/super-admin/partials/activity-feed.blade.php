{{-- A compact audit-log timeline. Expects $entries (ActivityLog collection with `user` loaded). --}}
@if ($entries->isEmpty())
    <x-super-admin.empty title="No activity yet" icon="clock">Actions by staff are recorded here as they happen.</x-super-admin.empty>
@else
    <ol class="relative grid gap-1">
        @foreach ($entries as $entry)
            <li>
                <a href="{{ route('super-admin.activity.show', $entry) }}" class="group flex items-start gap-3 rounded-2xl p-2.5 transition hover:bg-white/60">
                    @if ($entry->user)
                        <x-super-admin.avatar :user="$entry->user" size="sm" class="mt-0.5" />
                    @else
                        <span class="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full bg-white text-ink-3 ring-2 ring-white" aria-hidden="true"><x-icon name="info" class="size-3.5" /></span>
                    @endif
                    <span class="min-w-0 grow">
                        <span class="block text-sm text-ink">
                            <span class="font-semibold">{{ $entry->user?->name ?? 'Visitor / system' }}</span>
                            <span class="text-ink-2">{{ \Illuminate\Support\Str::lcfirst($entry->description) }}</span>
                        </span>
                        <span class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-ink-3">
                            <time datetime="{{ $entry->created_at->toIso8601String() }}" title="{{ $entry->created_at->format('j M Y, H:i:s') }}">{{ $entry->created_at->diffForHumans() }}</time>
                            <span aria-hidden="true">·</span>
                            <span>{{ $entry->event->label() }}</span>
                        </span>
                    </span>
                    @if ($entry->event->isSensitive())
                        <x-super-admin.badge tone="accent" class="shrink-0">Sensitive</x-super-admin.badge>
                    @elseif ($entry->event === \App\Enums\AuditEvent::LoginFailed || $entry->event === \App\Enums\AuditEvent::Lockout)
                        <x-super-admin.badge tone="warning" class="shrink-0">Security</x-super-admin.badge>
                    @endif
                </a>
            </li>
        @endforeach
    </ol>
@endif
