@extends('layouts.super-admin', ['title' => 'Security'])

@section('content')
    <x-super-admin.page-header eyebrow="Governance" title="Security centre" description="Login rules, account restrictions and sign-in problems. Blocking or signing out an account takes effect on its very next request." />

    <div class="mt-8 grid grid-cols-2 gap-4 xl:grid-cols-4">
        <x-super-admin.stat label="Failed sign-ins (7 days)" :value="$stats['failed']" icon="x-circle" :tone="$stats['failed'] > 0 ? 'warning' : 'neutral'" :href="route('super-admin.activity.index', ['group' => 'auth'])" />
        <x-super-admin.stat label="Lockouts (7 days)" :value="$stats['lockouts']" icon="lock" :tone="$stats['lockouts'] > 0 ? 'danger' : 'neutral'" />
        <x-super-admin.stat label="Blocked accounts" :value="$stats['blocked']" icon="alert" :tone="$stats['blocked'] > 0 ? 'danger' : 'neutral'" :href="route('super-admin.security.index', ['status' => 'blocked'])" />
        <x-super-admin.stat label="Two-factor enabled" :value="$stats['two_factor'].' / '.$stats['staff']" hint="Staff accounts using an authenticator app" icon="shield" tone="success" />
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-12">
        <div class="grid min-w-0 content-start gap-4 xl:col-span-8">
            <x-super-admin.filters :action="route('super-admin.security.index')" :search="$search" search-placeholder="Search staff by name or email" :active="$search !== '' || $role || $status">
                <x-super-admin.select name="role" label="Role" compact :options="['super_admin' => 'Super Admin', 'admin' => 'Administrator', 'employee' => 'Employee']" :selected="$role?->value" placeholder="Any role" />
                <x-super-admin.select name="status" label="Restriction" compact :options="['blocked' => 'Blocked', 'disabled' => 'Disabled / inactive', 'temporary_password' => 'Temporary password']" :selected="$status" placeholder="Any account" />
            </x-super-admin.filters>

            <x-super-admin.card title="Staff accounts" description="Open an account to block, unblock or end all of its sessions." icon="users" :padded="false">
                @if ($accounts->isEmpty())
                    <div class="p-6"><x-super-admin.empty title="No accounts found" icon="users" /></div>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($accounts as $account)
                            <li>
                                <details class="group" @if ($errors->any() && old('account_id') == $account->id) open @endif>
                                    <summary class="flex cursor-pointer flex-wrap items-center gap-3 px-5 py-3.5 transition hover:bg-white/50 sm:px-6">
                                        <x-super-admin.avatar :user="$account" />
                                        <span class="min-w-0 grow">
                                            <span class="flex flex-wrap items-center gap-2">
                                                <span class="truncate text-sm font-semibold">{{ $account->name }}</span>
                                                <span class="text-xs text-ink-3">{{ $account->role->label() }}</span>
                                                @if ($account->isOriginalSuperAdmin())
                                                    <x-super-admin.badge tone="accent">Original · protected</x-super-admin.badge>
                                                @endif
                                            </span>
                                            <span class="block truncate text-xs text-ink-3">{{ $account->email }} · last sign-in {{ $account->last_login_at?->diffForHumans() ?? 'never' }}{{ $account->last_login_ip ? ' from '.$account->last_login_ip : '' }}</span>
                                        </span>
                                        <x-super-admin.account-state :user="$account" />
                                        @if ($account->hasTwoFactorEnabled())
                                            <x-super-admin.badge tone="info" :dot="false">2FA</x-super-admin.badge>
                                        @endif
                                        <x-icon name="chevron-down" class="sa-chevron size-4 text-ink-3 transition-transform" />
                                    </summary>
                                    <div class="grid gap-4 border-t border-line bg-white/30 px-5 py-4 sm:grid-cols-2 sm:px-6">
                                        <div class="text-sm text-ink-2">
                                            <p>Account created {{ $account->created_at?->format('j M Y') }}.</p>
                                            <p class="mt-1">Sessions last revoked: {{ $account->sessions_revoked_at?->diffForHumans() ?? 'never' }}.</p>
                                            @if ($account->isAdmin())
                                                <a href="{{ route('super-admin.admins.show', $account) }}" class="mt-2 inline-flex items-center gap-1 font-semibold text-accent hover:underline">Open administrator<x-icon name="arrow-right" class="size-3.5" /></a>
                                            @elseif ($account->isEmployee())
                                                <a href="{{ route('super-admin.employees.show', $account) }}" class="mt-2 inline-flex items-center gap-1 font-semibold text-accent hover:underline">Open employee<x-icon name="arrow-right" class="size-3.5" /></a>
                                            @endif
                                        </div>
                                        @include('super-admin.partials.account-security', ['account' => $account])
                                    </div>
                                </details>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-super-admin.card>

            <div>{{ $accounts->links('super-admin.partials.pagination') }}</div>
        </div>

        <aside class="grid min-w-0 content-start gap-4 xl:col-span-4" aria-label="Login rules and recent events">
            <x-super-admin.card title="Login rules" description="Applied to every staff sign-in at /admin/login." icon="key">
                <form method="POST" action="{{ route('super-admin.security.rules') }}" class="grid gap-4" data-submit-state>
                    @csrf
                    @method('PUT')
                    <x-super-admin.field name="max_failed_attempts" type="number" label="Failed attempts before lockout" :value="$rules['max_failed_attempts']" required min="3" max="10" hint="Counted per email address. Between 3 and 10." />
                    <x-super-admin.field name="lockout_minutes" type="number" label="Lockout length (minutes)" :value="$rules['lockout_minutes']" required min="5" max="120" hint="Between 5 and 120 minutes." />
                    <x-super-admin.button type="submit" icon="check-circle" busy-label="Saving…">Save login rules</x-super-admin.button>
                </form>
                <ul class="mt-5 grid gap-2 border-t border-line pt-4 text-xs leading-relaxed text-ink-3">
                    <li class="flex gap-2"><x-super-admin.icon name="check-circle" class="size-3.5 shrink-0 text-success" />Passwords: 12+ characters, mixed case, numbers and symbols.</li>
                    <li class="flex gap-2"><x-super-admin.icon name="check-circle" class="size-3.5 shrink-0 text-success" />New and reset accounts must choose their own password first.</li>
                    <li class="flex gap-2"><x-super-admin.icon name="check-circle" class="size-3.5 shrink-0 text-success" />Changing a password ends that account’s other sessions.</li>
                    <li class="flex gap-2"><x-super-admin.icon name="check-circle" class="size-3.5 shrink-0 text-success" />Sensitive Super Admin actions need a password confirmed in the last 15 minutes.</li>
                </ul>
            </x-super-admin.card>

            <x-super-admin.card title="Recent security events" icon="alert">
                @if ($recentEvents->isEmpty())
                    <p class="text-sm text-ink-3">No security events recorded.</p>
                @else
                    <ol class="grid gap-3">
                        @foreach ($recentEvents as $entry)
                            <li class="text-sm">
                                <a href="{{ route('super-admin.activity.show', $entry) }}" class="font-medium hover:text-accent">{{ $entry->description }}</a>
                                <span class="block text-xs text-ink-3">
                                    {{ $entry->user?->name ?? ($entry->properties['email'] ?? 'Unknown') }} · {{ $entry->ip_address ?? 'no IP' }} · {{ $entry->created_at->diffForHumans() }}
                                </span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-super-admin.card>
        </aside>
    </div>
@endsection
