@extends('layouts.super-admin', ['title' => 'Notifications'])

@section('content')
    <x-super-admin.page-header eyebrow="Inbox" title="Notifications" :description="$unreadCount > 0 ? $unreadCount.' unread. Security alerts and approval requests arrive here, as switched on in Settings.' : 'Security alerts and approval requests arrive here, as switched on in Settings.'">
        <x-slot:actions>
            <x-super-admin.button :href="route('super-admin.settings.edit').'#notifications'" variant="secondary" icon="cog">Notification settings</x-super-admin.button>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('super-admin.notifications.read') }}" data-submit-state>
                    @csrf
                    <x-super-admin.button type="submit" icon="check-square" busy-label="Marking…">Mark all as read</x-super-admin.button>
                </form>
            @endif
        </x-slot:actions>
    </x-super-admin.page-header>

    <x-super-admin.card class="mt-8" :padded="false">
        @if ($notifications->isEmpty())
            <div class="p-6">
                <x-super-admin.empty title="You are all caught up" icon="bell">New security alerts and projects awaiting approval will appear here.</x-super-admin.empty>
            </div>
        @else
            <ul class="divide-y divide-line">
                @foreach ($notifications as $notification)
                    @php $isUnread = $notification->read_at === null; @endphp
                    <li>
                        <a href="{{ route('workspace.notifications.show', $notification->id) }}" @class(['flex items-start gap-4 px-5 py-4 transition hover:bg-white/60 sm:px-6', 'bg-white/40' => $isUnread])>
                            <span @class(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-accent' => $isUnread, 'bg-transparent' => ! $isUnread]) aria-hidden="true"></span>
                            <span class="min-w-0 grow">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span @class(['text-sm text-ink', 'font-semibold' => $isUnread, 'font-medium' => ! $isUnread])>{{ $notification->data['title'] ?? 'Notification' }}</span>
                                    @if ($isUnread)
                                        <x-super-admin.badge tone="accent" :dot="false">New</x-super-admin.badge>
                                    @endif
                                </span>
                                <span class="mt-1 block text-sm leading-relaxed text-ink-2">{{ $notification->data['message'] ?? '' }}</span>
                                <time class="mt-1 block text-xs text-ink-3" datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->diffForHumans() }} · {{ $notification->created_at->format('j M Y, H:i') }}</time>
                            </span>
                            <x-icon name="arrow-right" class="mt-1 size-4 shrink-0 text-ink-3" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-super-admin.card>

    <div class="mt-6">{{ $notifications->links('super-admin.partials.pagination') }}</div>
@endsection
