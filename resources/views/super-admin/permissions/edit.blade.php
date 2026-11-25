@extends('layouts.super-admin', ['title' => 'Roles & permissions'])

@section('content')
    <x-super-admin.page-header eyebrow="Organisation" title="Roles & permissions" description="Choose what administrators and employees may do. Changes apply immediately to the admin panel, the employee area and the API, through the same policies that already limit each role to its own team and tasks." />

    <div class="mt-8 grid grid-cols-1 gap-4 xl:grid-cols-12">
        <form method="POST" action="{{ route('super-admin.permissions.update') }}" class="grid min-w-0 content-start gap-4 xl:col-span-8" data-submit-state>
            @csrf
            @method('PUT')

            @foreach ($matrix as $roleValue => $roleMatrix)
                @php $groups = collect($roleMatrix['permissions'])->groupBy(fn (array $row) => $row['permission']->group()); @endphp
                <x-super-admin.card
                    :title="$roleMatrix['role']->label().' permissions'"
                    :description="$roleMatrix['role'] === \App\Enums\UserRole::Admin ? 'Within their own team, projects and tasks.' : 'On the tasks assigned to them.'"
                    :icon="$roleMatrix['role'] === \App\Enums\UserRole::Admin ? 'shield' : 'users'"
                    :id="'role-'.$roleValue"
                >
                    <div class="grid gap-6">
                        @foreach ($groups as $group => $rows)
                            <fieldset>
                                <legend class="text-xs font-semibold tracking-[0.12em] text-ink-3 uppercase">{{ $group }}</legend>
                                <ul class="mt-2 divide-y divide-line rounded-2xl bg-white/50 ring-1 ring-line">
                                    @foreach ($rows as $row)
                                        @php
                                            $permission = $row['permission'];
                                            $inputId = 'permission-'.$roleValue.'-'.str_replace('.', '-', $permission->value);
                                        @endphp
                                        <li>
                                            <label for="{{ $inputId }}" class="flex cursor-pointer items-start justify-between gap-4 px-4 py-3.5">
                                                <span class="min-w-0">
                                                    <span class="flex flex-wrap items-center gap-2 text-sm font-semibold text-ink">
                                                        {{ $permission->label() }}
                                                        @unless ($row['granted'])
                                                            <x-super-admin.badge tone="danger">Revoked</x-super-admin.badge>
                                                        @endunless
                                                    </span>
                                                    <span class="mt-0.5 block text-xs leading-relaxed text-ink-3">{{ $permission->description() }}</span>
                                                </span>
                                                <input
                                                    id="{{ $inputId }}"
                                                    type="checkbox"
                                                    class="sa-switch mt-0.5"
                                                    name="permissions[{{ $roleValue }}][]"
                                                    value="{{ $permission->value }}"
                                                    @checked($row['granted'])
                                                >
                                            </label>
                                        </li>
                                    @endforeach
                                </ul>
                            </fieldset>
                        @endforeach
                    </div>
                </x-super-admin.card>
            @endforeach

            <div class="glass sticky bottom-3 z-10 flex flex-wrap items-center justify-between gap-3 rounded-2xl px-4 py-3">
                <p class="flex items-center gap-2 text-sm text-ink-2"><x-super-admin.icon name="lock" class="size-4 text-accent" />Saving asks for your password if you have not confirmed it in the last 15 minutes.</p>
                <x-super-admin.button type="submit" icon="check-circle" busy-label="Saving…">Save permissions</x-super-admin.button>
            </div>
        </form>

        <aside class="grid min-w-0 content-start gap-4 xl:col-span-4" aria-label="About permissions">
            <x-super-admin.card title="How permissions work" icon="key">
                <ul class="grid gap-3 text-sm leading-relaxed text-ink-2">
                    <li class="flex gap-2.5"><x-super-admin.icon name="check-circle" class="mt-0.5 size-4 shrink-0 text-success" />Every permission is on by default, so nothing changes until you switch one off.</li>
                    <li class="flex gap-2.5"><x-super-admin.icon name="shield" class="mt-0.5 size-4 shrink-0 text-accent" />Permissions only narrow access. An administrator never sees another team’s work, whatever is switched on.</li>
                    <li class="flex gap-2.5"><x-super-admin.icon name="lock" class="mt-0.5 size-4 shrink-0 text-ink-3" />Super Admins always have every permission; it cannot be removed.</li>
                    <li class="flex gap-2.5"><x-super-admin.icon name="eye" class="mt-0.5 size-4 shrink-0 text-ink-3" />Buttons for switched-off actions are hidden, and the server refuses the action even if it is attempted directly.</li>
                </ul>
            </x-super-admin.card>

            <x-super-admin.card title="Recent changes" icon="clock">
                @if ($history->isEmpty())
                    <p class="text-sm text-ink-3">No permission has been changed yet.</p>
                @else
                    <ol class="grid gap-3">
                        @foreach ($history as $entry)
                            <li class="text-sm">
                                <a href="{{ route('super-admin.activity.show', $entry) }}" class="font-semibold hover:text-accent">{{ $entry->description }}</a>
                                <span class="block text-xs text-ink-3">{{ $entry->user?->name ?? 'Unknown' }} · {{ $entry->created_at->diffForHumans() }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-super-admin.card>
        </aside>
    </div>
@endsection
