@extends('layouts.super-admin', ['title' => 'Audit entry #'.$entry->id])

@php
    $properties = $entry->properties ?? [];
    $changes = is_array($properties['changes'] ?? null) ? $properties['changes'] : null;
    $other = \Illuminate\Support\Arr::except($properties, ['changes']);
    $display = fn ($value): string => match (true) {
        $value === null => '—',
        is_bool($value) => $value ? 'Yes' : 'No',
        is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        default => (string) $value,
    };
@endphp

@section('content')
    <a href="{{ route('super-admin.activity.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-3 transition hover:text-ink">
        <x-icon name="arrow-left" class="size-4" />Activity log
    </a>

    <x-super-admin.page-header class="mt-4" :eyebrow="$entry->event->label()" :title="$entry->description">
        <x-slot:meta>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                @if ($entry->event->isSensitive())
                    <x-super-admin.badge tone="accent">Sensitive operation</x-super-admin.badge>
                @endif
                <span class="text-sm text-ink-3">Entry #{{ $entry->id }} · append-only</span>
            </div>
        </x-slot:meta>
    </x-super-admin.page-header>

    <div class="mt-4 grid grid-cols-1 gap-3 xl:grid-cols-12">
        <div class="grid min-w-0 content-start gap-4 xl:col-span-8">
            @if ($changes)
                <x-super-admin.card title="What changed" icon="swap" :padded="false">
                    <div class="overflow-x-auto">
                        <table class="sa-table">
                            <caption class="sr-only">Changes recorded in this entry</caption>
                            <thead><tr><th scope="col">Field</th><th scope="col">Before</th><th scope="col">After</th></tr></thead>
                            <tbody>
                                @foreach ($changes as $field => $change)
                                    @if (is_array($change) && array_key_exists('from', $change))
                                        <tr>
                                            <th scope="row" class="px-4 py-3 text-left font-semibold">{{ is_string($field) ? str_replace('_', ' ', ucfirst($field)) : '—' }}</th>
                                            <td class="text-ink-3 line-through decoration-danger/40">{{ $display($change['from']) }}</td>
                                            <td class="font-medium text-ink">{{ $display($change['to'] ?? null) }}</td>
                                        </tr>
                                    @else
                                        <tr>
                                            <td colspan="3" class="text-ink-2">{{ $display($change) }}</td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-super-admin.card>
            @endif

            <x-super-admin.card title="Recorded details" description="Secrets such as passwords and tokens are removed before anything is written." icon="info">
                @if ($other === [])
                    <p class="text-sm text-ink-3">No further details were recorded.</p>
                @else
                    <dl class="grid gap-3 text-sm">
                        @foreach ($other as $key => $value)
                            <div class="grid gap-1 border-b border-line pb-3 last:border-0 sm:grid-cols-3">
                                <dt class="text-ink-3">{{ is_string($key) ? str_replace('_', ' ', ucfirst($key)) : $key }}</dt>
                                <dd class="font-medium break-words text-ink sm:col-span-2">{{ $display($value) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </x-super-admin.card>
        </div>

        <aside class="grid min-w-0 content-start gap-4 xl:col-span-4" aria-label="Entry context">
            <x-super-admin.card title="Who and when" icon="user">
                <dl class="grid gap-3 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-ink-3">Staff member</dt><dd class="text-right font-medium">{{ $entry->user ? $entry->user->name.' ('.$entry->user->role->label().')' : 'Visitor / system' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink-3">When</dt><dd class="text-right font-medium">{{ $entry->created_at->format('j M Y, H:i:s') }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink-3">IP address</dt><dd class="text-right font-medium tabular-nums">{{ $entry->ip_address ?? '—' }}</dd></div>
                    <div class="grid gap-1"><dt class="text-ink-3">Browser</dt><dd class="text-xs break-words text-ink-2">{{ $entry->user_agent ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink-3">Record</dt><dd class="text-right font-medium">{{ $entry->subject_type ? str_replace('_', ' ', $entry->subject_type).' #'.$entry->subject_id : '—' }}</dd></div>
                </dl>
            </x-super-admin.card>

            @if ($entry->user)
                <x-super-admin.button :href="route('super-admin.activity.index', ['user' => $entry->user_id])" variant="secondary" icon="filter">All activity by {{ strtok($entry->user->name, ' ') }}</x-super-admin.button>
            @endif
        </aside>
    </div>
@endsection
