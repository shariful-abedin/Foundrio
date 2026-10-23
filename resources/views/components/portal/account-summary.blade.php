@props(['user'])

<section {{ $attributes }} aria-labelledby="account-summary-title">
    <h2 id="account-summary-title" class="eyebrow text-brass-deep">Your account</h2>

    <dl class="mt-8 grid gap-px border-y border-ink/12 bg-ink/12 sm:grid-cols-2 lg:grid-cols-4">
        <div class="bg-paper py-7 sm:pr-8">
            <dt class="text-[0.7rem] font-medium tracking-[0.24em] text-slate uppercase">Name</dt>
            <dd class="mt-3 font-display text-lg font-medium">{{ $user->name }}</dd>
        </div>
        <div class="bg-paper py-7 sm:pl-8 lg:px-8">
            <dt class="text-[0.7rem] font-medium tracking-[0.24em] text-slate uppercase">Email</dt>
            <dd class="mt-3 font-display text-lg font-medium break-all">{{ $user->email }}</dd>
        </div>
        <div class="bg-paper py-7 sm:pr-8 lg:px-8">
            <dt class="text-[0.7rem] font-medium tracking-[0.24em] text-slate uppercase">Role</dt>
            <dd class="mt-3 font-display text-lg font-medium">{{ $user->role->label() }}</dd>
        </div>
        <div class="bg-paper py-7 sm:pl-8">
            <dt class="text-[0.7rem] font-medium tracking-[0.24em] text-slate uppercase">Password</dt>
            <dd class="mt-3 text-base text-steel">
                Changed {{ $user->password_changed_at?->diffForHumans() ?? 'never' }}
            </dd>
            <dd class="mt-4">
                <a href="{{ route('password.change') }}" class="link-arrow text-ink">
                    <span>Change password</span>
                    <x-icon name="arrow-right" class="size-4 text-brass-deep" />
                </a>
            </dd>
        </div>
    </dl>
</section>
