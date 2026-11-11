@extends('layouts.workspace', ['title' => 'Notifications'])

@section('content')
    <x-workspace.page-header eyebrow="Account" title="Notifications" description="Task assignments, status changes, comments and work updates that involve you.">
        @if ($unreadCount > 0)
            <x-slot:actions>
                <form method="POST" action="{{ route('workspace.notifications.read') }}" data-submit-state>
                    @csrf
                    <x-form.submit variant="primary" busy-label="Marking…" class="min-h-11 sm:w-auto">Mark all as read</x-form.submit>
                </form>
            </x-slot:actions>
        @endif
    </x-workspace.page-header>

    @if ($notifications->isEmpty())
        <x-workspace.empty title="No notifications yet" icon="bell" class="mt-10">You will be notified here when something changes on a task that involves you.</x-workspace.empty>
    @else
        <p class="mt-10 text-sm text-paper/60" role="status">{{ trans_choice('{0} Everything is read|{1} :count unread notification|[2,*] :count unread notifications', $unreadCount) }}</p>

        <ul class="mt-4 divide-y divide-paper/8 border border-paper/10 admin:overflow-hidden admin:rounded-lg admin:shadow-card">
            @foreach ($notifications as $notification)
                <li>
                    <a href="{{ route('workspace.notifications.show', $notification->id) }}" @class(['group flex gap-4 px-5 py-5 transition-colors hover:bg-paper/3', 'bg-paper/4' => $notification->unread()])>
                        <span @class(['mt-2 size-2 shrink-0 rounded-full', 'bg-brass' => $notification->unread(), 'bg-paper/15' => ! $notification->unread()]) aria-hidden="true"></span>
                        <span class="min-w-0">
                            <span class="block font-medium transition-colors group-hover:text-brass">
                                @if ($notification->unread())
                                    <span class="sr-only">Unread:</span>
                                @endif
                                {{ $notification->data['title'] ?? 'Notification' }}
                            </span>
                            <span class="mt-1 block break-words text-sm text-paper/70">{{ $notification->data['message'] ?? '' }}</span>
                            <time datetime="{{ $notification->created_at->toIso8601String() }}" class="mt-2 block text-xs text-paper/45 admin:text-paper/55">{{ $notification->created_at->diffForHumans() }}</time>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="mt-8 text-paper">{{ $notifications->links() }}</div>
    @endif
@endsection
