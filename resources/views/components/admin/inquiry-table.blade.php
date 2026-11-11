@props([
    // Project inquiries to list (a collection or a page of a paginator).
    'inquiries',
    'caption' => 'Project inquiries',
])

{{-- Scrolls sideways on narrow screens instead of squeezing the columns. --}}
<div {{ $attributes->class('relative overflow-x-auto rounded-xl border border-paper/10 bg-charcoal shadow-card') }}>
    <table class="w-full min-w-[60rem] text-left text-sm">
        <caption class="sr-only">{{ $caption }}</caption>
        <thead class="border-b border-paper/10 bg-graphite/60 text-[0.68rem] tracking-[0.08em] text-paper/55 uppercase">
            <tr>
                <th scope="col" class="px-4 py-3.5 font-medium">ID</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Client &amp; contact</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Company</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Project</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Budget</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Submitted</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Status</th>
                <th scope="col" class="px-4 py-3.5 font-medium"><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-paper/8">
            @foreach ($inquiries as $inquiry)
                <tr class="align-top transition-colors hover:bg-paper/3">
                    <td class="px-4 py-4 font-display text-paper/60 tabular-nums">{{ $inquiry->reference() }}</td>
                    <td class="px-4 py-4">
                        <span @class(['flex items-center gap-2', 'font-semibold text-paper' => $inquiry->read_at === null, 'font-medium text-paper/90' => $inquiry->read_at !== null])>
                            @if ($inquiry->read_at === null)
                                <span class="size-1.5 shrink-0 rounded-full bg-brass" aria-hidden="true"></span>
                                <span class="sr-only">Unread:</span>
                            @endif
                            {{ $inquiry->name }}
                        </span>
                        <a href="mailto:{{ $inquiry->email }}" class="mt-1 block break-words text-paper/60 transition-colors hover:text-brass">{{ $inquiry->email }}</a>
                        <span class="mt-1 block whitespace-nowrap text-paper/60">{{ $inquiry->phone ?? 'No phone' }}</span>
                    </td>
                    <td class="px-4 py-4 text-paper/75">{{ $inquiry->company ?? '—' }}</td>
                    <td class="max-w-72 px-4 py-4">
                        <a href="{{ route('admin.inquiries.show', $inquiry) }}" class="font-medium text-paper transition-colors hover:text-brass">{{ $inquiry->subject }}</a>
                        <span class="mt-1 block text-paper/55">{{ $inquiry->project_type?->label() ?? '—' }}</span>
                    </td>
                    <td class="px-4 py-4 text-paper/75">{{ $inquiry->budget?->label() ?? '—' }}</td>
                    <td class="px-4 py-4 whitespace-nowrap text-paper/75">
                        <time datetime="{{ $inquiry->created_at->toIso8601String() }}">{{ $inquiry->created_at->format('j M Y') }}</time>
                        <span class="mt-1 block text-paper/50">{{ $inquiry->created_at->format('g:i a') }}</span>
                    </td>
                    <td class="px-4 py-4"><x-admin.status-badge :status="$inquiry->status" /></td>
                    <td class="px-4 py-4 text-right">
                        <a href="{{ route('admin.inquiries.show', $inquiry) }}" class="link-arrow whitespace-nowrap text-paper/75 transition-colors hover:text-paper">
                            <span>View<span class="sr-only"> inquiry {{ $inquiry->reference() }}</span></span>
                            <x-icon name="arrow-right" class="size-4 text-brass" />
                        </a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
