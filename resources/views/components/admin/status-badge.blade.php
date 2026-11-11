@props(['status'])

@php
    // Any enum with label() and tone(): inquiry, task, project and transaction statuses, task priorities.
    /** @var \App\Enums\InquiryStatus|\App\Enums\TaskStatus|\App\Enums\TaskPriority|\App\Enums\ProjectStatus|\App\Enums\TransactionType $status */
    $tones = [
        'info' => 'border-brass/40 bg-brass/10 text-brass',
        'neutral' => 'border-paper/20 bg-paper/5 text-paper/75',
        'progress' => 'border-sky-300/30 bg-sky-300/10 text-sky-200',
        'success' => 'border-emerald-300/30 bg-emerald-300/10 text-emerald-200',
        'warning' => 'border-amber-300/30 bg-amber-300/10 text-amber-200',
        'danger' => 'border-red-300/30 bg-red-400/10 text-red-200',
        'accent' => 'border-violet-300/30 bg-violet-300/10 text-violet-200',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-2 border px-2.5 py-1 text-[0.68rem] font-medium tracking-[0.14em] whitespace-nowrap uppercase admin:rounded-full admin:px-2.5 admin:text-xs admin:tracking-normal admin:normal-case', $tones[$status->tone()]]) }}>
    <span class="size-1.5 shrink-0 rounded-full bg-current" aria-hidden="true"></span>
    {{ $status->label() }}
</span>
