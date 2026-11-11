{{-- What is waiting on the signed-in administrator, shown first on both admin dashboards. --}}
@use('App\Enums\InquiryStatus')

@php
    $attentionItems = [
        [
            'count' => $inquirySummary['new'],
            'label' => str('New inquiry')->plural($inquirySummary['new']),
            'waiting' => $inquirySummary['unread'] > 0 ? trans_choice('{1} :count not yet opened|[2,*] :count not yet opened', $inquirySummary['unread']) : 'Waiting for a reply',
            'idle' => 'No new requests from the website',
            'href' => route('admin.inquiries.index', ['status' => InquiryStatus::New->value]),
            'icon' => 'consult',
            'urgent' => false,
        ],
        [
            'count' => $taskSummary['overdue'],
            'label' => str('Overdue task')->plural($taskSummary['overdue']),
            'waiting' => 'Open past their deadline',
            'idle' => 'Every open task is on schedule',
            'href' => route('admin.tasks.index', ['overdue' => 1]),
            'icon' => 'alert',
            'urgent' => true,
        ],
        [
            'count' => $unreadNotificationCount,
            'label' => str('Unread notification')->plural($unreadNotificationCount),
            'waiting' => 'Task updates and comments for you',
            'idle' => 'You have read everything',
            'href' => route('workspace.notifications.index'),
            'icon' => 'bell',
            'urgent' => false,
        ],
    ];
    $isAllClear = collect($attentionItems)->sum('count') === 0;
@endphp

<section class="mt-10" aria-labelledby="attention-title">
    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
        <h2 id="attention-title" class="text-base font-semibold text-paper">Needs your attention</h2>
        @if ($isAllClear)
            <p class="text-sm text-emerald-200">You are all caught up.</p>
        @endif
    </div>

    <ul class="mt-4 grid gap-3 md:grid-cols-3">
        @foreach ($attentionItems as $item)
            @php($isWaiting = $item['count'] > 0)
            <li>
                <a
                    href="{{ $item['href'] }}"
                    @class([
                        'group flex h-full items-center gap-4 rounded-xl border p-4 shadow-card transition duration-300 ease-architect hover:-translate-y-0.5 hover:shadow-card-raised',
                        'border-paper/10 bg-charcoal hover:border-brass/50' => ! $isWaiting,
                        'border-brass/40 bg-brass/8 hover:border-brass' => $isWaiting && ! $item['urgent'],
                        'border-red-400/40 bg-red-500/8 hover:border-red-300' => $isWaiting && $item['urgent'],
                    ])
                >
                    <span @class([
                        'flex size-11 shrink-0 items-center justify-center rounded-lg',
                        'bg-paper/5 text-paper/55' => ! $isWaiting,
                        'bg-brass/15 text-brass' => $isWaiting && ! $item['urgent'],
                        'bg-red-400/15 text-red-300' => $isWaiting && $item['urgent'],
                    ])>
                        <x-icon :name="$item['icon']" class="size-5" />
                    </span>
                    <span class="min-w-0 grow">
                        <span class="flex flex-wrap items-baseline gap-x-2">
                            <span class="font-display text-2xl leading-none font-medium tabular-nums">{{ $item['count'] }}</span>
                            <span class="text-sm font-medium">{{ $item['label'] }}</span>
                        </span>
                        <span class="mt-1.5 block text-sm text-paper/60">{{ $isWaiting ? $item['waiting'] : $item['idle'] }}</span>
                    </span>
                    <x-icon name="arrow-right" class="size-4 shrink-0 text-brass transition-transform duration-500 ease-architect group-hover:translate-x-1" />
                </a>
            </li>
        @endforeach
    </ul>
</section>
