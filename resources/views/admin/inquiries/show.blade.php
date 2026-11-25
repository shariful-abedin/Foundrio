@php
    /** @var \App\Models\Inquiry $inquiry */
    $details = [
        'Project type' => $inquiry->project_type?->label(),
        'Project location' => $inquiry->project_location,
        'Estimated budget' => $inquiry->budget?->label(),
        'Expected start date' => $inquiry->expected_start_date?->format('j F Y'),
        'Preferred contact method' => $inquiry->preferred_contact_method?->label(),
    ];
@endphp

@extends('layouts.workspace', ['title' => 'Inquiry '.$inquiry->reference()])

@section('content')
    <a href="{{ route('admin.inquiries.index') }}" class="inline-flex min-h-11 items-center gap-3 text-sm text-paper/65 transition-colors hover:text-paper">
        <x-icon name="arrow-left" class="size-4 text-brass" />
        All project inquiries
    </a>

    <div class="mt-6 flex flex-col gap-5 border-b border-paper/10 pb-8 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <p class="eyebrow text-brass">Inquiry {{ $inquiry->reference() }}</p>
            <h1 class="mt-5 font-display text-[clamp(1.5rem,2.4vw,2rem)] leading-tight font-semibold tracking-[-0.02em] break-words">{{ $inquiry->subject }}</h1>
            <p class="mt-3 text-sm text-paper/60">
                Submitted <time datetime="{{ $inquiry->created_at->toIso8601String() }}">{{ $inquiry->created_at->format('j F Y, g:i a') }}</time>
                · {{ $inquiry->created_at->diffForHumans() }}
            </p>
        </div>
        <x-admin.status-badge :status="$inquiry->status" class="self-start sm:self-auto" />
    </div>

    <div class="mt-10 grid grid-cols-1 gap-8 xl:grid-cols-12">
        <div class="grid grid-cols-1 content-start gap-8 xl:col-span-8">
            <section class="rounded-xl border border-paper/10 bg-charcoal p-6 shadow-card sm:p-8" aria-labelledby="description-title">
                <h2 id="description-title" class="text-base font-semibold text-paper">Project description</h2>
                <p class="mt-5 text-base leading-relaxed break-words whitespace-pre-line text-paper/90">{{ $inquiry->message }}</p>
            </section>

            <section class="rounded-xl border border-paper/10 bg-charcoal p-6 shadow-card sm:p-8" aria-labelledby="details-title">
                <h2 id="details-title" class="text-base font-semibold text-paper">Project details</h2>
                <dl class="mt-5 grid gap-px bg-paper/10 sm:grid-cols-2">
                    @foreach ($details as $label => $value)
                        <div class="bg-charcoal py-4 sm:odd:pr-6 sm:even:pl-6 sm:last:odd:col-span-2">
                            <dt class="text-sm text-paper/55">{{ $label }}</dt>
                            <dd class="mt-1.5 font-medium">{{ $value ?? 'Not provided' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            <section class="rounded-xl border border-paper/10 bg-charcoal p-6 shadow-card sm:p-8" aria-labelledby="client-title">
                <h2 id="client-title" class="text-base font-semibold text-paper">Client</h2>
                <dl class="mt-5 grid gap-px bg-paper/10 sm:grid-cols-2">
                    <div class="bg-charcoal py-4 sm:pr-6">
                        <dt class="text-sm text-paper/55">Name</dt>
                        <dd class="mt-1.5 font-medium break-words">{{ $inquiry->name }}</dd>
                    </div>
                    <div class="bg-charcoal py-4 sm:pl-6">
                        <dt class="text-sm text-paper/55">Company / organization</dt>
                        <dd class="mt-1.5 font-medium break-words">{{ $inquiry->company ?? 'Not provided' }}</dd>
                    </div>
                    <div class="bg-charcoal py-4 sm:pr-6">
                        <dt class="text-sm text-paper/55">Email</dt>
                        <dd class="mt-1.5"><a href="mailto:{{ $inquiry->email }}" class="font-medium break-all text-paper transition-colors hover:text-brass">{{ $inquiry->email }}</a></dd>
                    </div>
                    <div class="bg-charcoal py-4 sm:pl-6">
                        <dt class="text-sm text-paper/55">Phone</dt>
                        <dd class="mt-1.5">
                            @if ($inquiry->phone)
                                <a href="tel:{{ preg_replace('/[^\d+]/', '', $inquiry->phone) }}" class="font-medium text-paper transition-colors hover:text-brass">{{ $inquiry->phone }}</a>
                            @else
                                <span class="font-medium">Not provided</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>
        </div>

        <aside class="grid grid-cols-1 content-start gap-8 xl:col-span-4" aria-label="Manage this inquiry">
            @can('update', $inquiry)
            <section class="rounded-xl border border-paper/10 bg-charcoal p-6 shadow-card" aria-labelledby="status-title">
                <h2 id="status-title" class="text-base font-semibold text-paper">Inquiry status</h2>
                <form method="POST" action="{{ route('admin.inquiries.status', $inquiry) }}" class="mt-5 grid gap-4" data-submit-state>
                    @csrf
                    @method('PATCH')

                    <x-form.select
                        tone="dark"
                        name="status"
                        label="Mark as"
                        :options="$statuses"
                        :selected="old('status', $inquiry->status->value)"
                        required
                    />

                    <x-form.submit variant="primary" busy-label="Saving…">Update status</x-form.submit>
                </form>
            </section>
            @endcan

            <section class="rounded-xl border border-paper/10 bg-charcoal p-6 shadow-card" aria-labelledby="record-title">
                <h2 id="record-title" class="text-base font-semibold text-paper">Record</h2>
                <dl class="mt-5 grid gap-4 text-sm">
                    <div>
                        <dt class="text-paper/55">Submitted</dt>
                        <dd class="mt-1">{{ $inquiry->created_at->format('j M Y, g:i a') }}</dd>
                    </div>
                    <div>
                        <dt class="text-paper/55">Last updated</dt>
                        <dd class="mt-1">{{ $inquiry->updated_at->format('j M Y, g:i a') }}</dd>
                    </div>
                    <div>
                        <dt class="text-paper/55">Status last changed by</dt>
                        <dd class="mt-1">{{ $inquiry->handler?->name ?? 'Nobody yet' }}</dd>
                    </div>
                </dl>
            </section>

            @can('delete', $inquiry)
            <section class="rounded-xl border border-red-400/30 bg-red-500/5 p-6" aria-labelledby="delete-title">
                <h2 id="delete-title" class="text-base font-semibold text-red-200">Delete inquiry</h2>
                <p class="mt-3 text-sm leading-relaxed text-paper/65">The inquiry will be removed from the admin panel. This cannot be undone from here.</p>

                <form method="POST" action="{{ route('admin.inquiries.destroy', $inquiry) }}" class="mt-5 grid gap-4" data-submit-state>
                    @csrf
                    @method('DELETE')

                    <div>
                        <label class="flex cursor-pointer items-start gap-3 text-sm text-paper/85">
                            <input
                                type="checkbox"
                                name="confirm_deletion"
                                value="1"
                                class="mt-0.5 size-4 shrink-0 cursor-pointer accent-red-500"
                                required
                                @error('confirm_deletion') aria-invalid="true" aria-describedby="confirm_deletion-error" @enderror
                            >
                            Yes, delete inquiry {{ $inquiry->reference() }}
                        </label>
                        @error('confirm_deletion')
                            <p id="confirm_deletion-error" class="mt-2 text-sm leading-relaxed text-red-300">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-form.submit variant="danger" busy-label="Deleting…">Delete inquiry</x-form.submit>
                </form>
            </section>
            @endcan
        </aside>
    </div>
@endsection
