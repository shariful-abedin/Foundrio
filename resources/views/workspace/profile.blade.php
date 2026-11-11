@php
    /** @var \App\Models\User $user */
    $profile = $user->employeeProfile;
    $managedDetails = array_filter([
        'Role' => $user->role->label(),
        'Email (sign-in)' => $user->email,
        'Staff code' => $profile?->employee_code,
        'Designation' => $profile?->designation,
        'Department' => $profile?->department?->label(),
        'Managed by' => $profile ? ($profile->manager?->name ?? 'Unassigned') : null,
        'Joined' => $profile?->joined_on?->format('j F Y'),
        'Last sign-in' => $user->last_login_at?->format('j M Y, g:i a'),
    ]);
@endphp

@extends('layouts.workspace', ['title' => 'My profile'])

@section('content')
    <x-workspace.page-header eyebrow="Account" title="My profile" description="Your role, email address and job details are managed by a super administrator. You can update your name and contact details here." />

    <div class="mt-10 grid gap-8 lg:grid-cols-12">
        <form method="POST" action="{{ route('workspace.profile.update') }}" class="grid content-start gap-8 lg:col-span-7" data-submit-state>
            @csrf
            @method('PUT')

            <x-workspace.panel title="Your details">
                <div class="grid gap-6">
                    <x-form.input tone="dark" name="name" label="Full name" :value="old('name', $user->name)" required maxlength="255" autocomplete="name" />

                    @if ($profile)
                        <x-form.input tone="dark" name="phone" type="tel" label="Phone" :value="old('phone', $profile->phone)" maxlength="30" autocomplete="tel" />
                        <x-form.input tone="dark" name="address" label="Address" :value="old('address', $profile->address)" maxlength="255" autocomplete="street-address" />
                        <x-form.textarea tone="dark" name="bio" label="About you" :value="old('bio', $profile->bio)" maxlength="1000" class="min-h-28" hint="A short note your colleagues see on your profile." />
                    @endif
                </div>
            </x-workspace.panel>

            <div>
                <x-form.submit variant="primary" busy-label="Saving…" class="sm:w-auto">Save profile</x-form.submit>
            </div>
        </form>

        <aside class="grid content-start gap-8 lg:col-span-5" aria-label="Account details">
            <x-workspace.panel title="Account">
                <div class="flex items-center gap-4">
                    <span class="flex size-14 shrink-0 items-center justify-center border border-paper/25 font-display text-lg font-medium admin:rounded-lg admin:border-brass/40 admin:bg-brass/10 admin:text-brass" aria-hidden="true">{{ $user->initials() }}</span>
                    <p class="min-w-0">
                        <span class="block truncate font-display text-lg font-medium">{{ $user->name }}</span>
                        <span class="mt-1 block text-[0.68rem] tracking-[0.2em] text-paper/55 uppercase">{{ $user->role->label() }}</span>
                    </p>
                </div>
                <dl class="mt-6 grid gap-4 text-sm">
                    @foreach ($managedDetails as $label => $value)
                        <div>
                            <dt class="text-paper/55">{{ $label }}</dt>
                            <dd class="mt-1 break-words">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-workspace.panel>

            <x-workspace.panel title="Security">
                <p class="text-sm text-paper/65">Password last changed {{ $user->password_changed_at?->diffForHumans() ?? 'never' }}.</p>
                <a href="{{ route('password.change') }}" class="link-arrow mt-5 text-paper/80 transition-colors hover:text-paper">
                    <span>Change password</span>
                    <x-icon name="arrow-right" class="size-4 text-brass" />
                </a>
            </x-workspace.panel>
        </aside>
    </div>
@endsection
