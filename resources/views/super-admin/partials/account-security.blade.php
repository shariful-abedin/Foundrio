{{--
    Block, unblock and force-logout controls for one staff account ($account).
    Hidden entirely when the policy forbids them (own account, the original
    Super Admin, or another Super Admin for a non-original Super Admin); the
    reason is shown instead.
--}}
@php
    $decision = \Illuminate\Support\Facades\Gate::inspect('manageAccountSecurity', $account);
    $formId = 'block-'.$account->id;
@endphp

@if ($decision->denied())
    <p class="flex items-start gap-2 text-sm text-ink-3"><x-super-admin.icon name="lock" class="mt-0.5 size-4 shrink-0" />{{ $decision->message() }}</p>
@else
    <div class="grid gap-3">
        @if ($account->isBlocked())
            <div class="rounded-2xl bg-danger-soft/70 p-4 text-sm text-[#8a1a12] ring-1 ring-danger/15">
                <p class="font-semibold">Blocked {{ $account->blocked_until ? 'until '.$account->blocked_until->format('j M Y, H:i') : 'until further notice' }}</p>
                <p class="mt-1 leading-relaxed">{{ $account->blocked_reason }}</p>
                <p class="mt-1 text-xs opacity-80">By {{ $account->blocker?->name ?? 'a Super Admin' }} · {{ $account->blocked_at?->diffForHumans() }}</p>
            </div>
            <form method="POST" action="{{ route('super-admin.security.unblock', $account) }}" data-submit-state>
                @csrf
                @method('DELETE')
                <x-super-admin.button type="submit" variant="secondary" icon="check-circle" busy-label="Unblocking…" class="w-full">Unblock account</x-super-admin.button>
            </form>
        @else
            <details class="group rounded-2xl bg-white/50 ring-1 ring-line" @if ($errors->has('reason') && old('account_id') == $account->id) open @endif>
                <summary class="flex cursor-pointer items-center justify-between gap-3 px-4 py-3 text-sm font-semibold text-ink">
                    <span class="inline-flex items-center gap-2"><x-super-admin.icon name="lock" class="size-4 text-danger" />Block account</span>
                    <x-icon name="chevron-down" class="sa-chevron size-4 text-ink-3 transition-transform" />
                </summary>
                <form method="POST" action="{{ route('super-admin.security.block', $account) }}" class="grid gap-4 border-t border-line px-4 pt-4 pb-4" data-submit-state>
                    @csrf
                    <input type="hidden" name="account_id" value="{{ $account->id }}">
                    <x-super-admin.textarea name="reason" :id="$formId.'-reason'" label="Reason" required minlength="5" maxlength="255" class="min-h-20" hint="Recorded in the audit log and shown on the account." />
                    <x-super-admin.field name="blocked_until" :id="$formId.'-until'" type="datetime-local" label="Block until (optional)" hint="Leave empty to block until you unblock it. At most one year." />
                    <x-super-admin.button type="submit" variant="danger" icon="lock" busy-label="Blocking…">Block and sign out</x-super-admin.button>
                </form>
            </details>
        @endif

        <form method="POST" action="{{ route('super-admin.security.logout', $account) }}" data-submit-state>
            @csrf
            <x-super-admin.button type="submit" variant="secondary" icon="logout" busy-label="Signing out…" class="w-full">Force logout everywhere</x-super-admin.button>
        </form>
    </div>
@endif
