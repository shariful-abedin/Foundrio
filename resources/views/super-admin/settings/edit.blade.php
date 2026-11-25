@extends('layouts.super-admin', ['title' => 'Settings'])

@section('content')
    <x-super-admin.page-header eyebrow="System" title="Settings" description="Company details and logo for the panel and exported reports, who gets notified about what, and the server application email is sent through." />

    <nav class="glass mt-6 inline-flex flex-wrap gap-1 rounded-2xl p-1.5" aria-label="Settings sections">
        @foreach (['company' => 'Company', 'notifications' => 'Notifications', 'mail' => 'Email server'] as $anchor => $label)
            <a href="#{{ $anchor }}" class="rounded-xl px-3.5 py-2 text-sm font-medium text-ink-2 transition hover:bg-white hover:text-ink">{{ $label }}</a>
        @endforeach
    </nav>

    <div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-12">
        <x-super-admin.card id="company" title="Company information" description="Shown in the panel and on every exported report. Empty fields fall back to the details published on the website." icon="building" class="xl:col-span-8">
            <form method="POST" action="{{ route('super-admin.settings.company') }}" class="grid gap-5 sm:grid-cols-2" data-submit-state>
                @csrf
                @method('PUT')
                <div class="sm:col-span-2"><x-super-admin.field name="name" label="Company name" :value="$company['name']" required maxlength="120" /></div>
                <x-super-admin.field name="email" type="email" label="Contact email" :value="$company['email']" maxlength="255" />
                <x-super-admin.field name="phone" type="tel" label="Phone" :value="$company['phone']" maxlength="30" />
                <x-super-admin.field name="address" label="Address" :value="$company['address']" maxlength="255" />
                <x-super-admin.field name="website" type="url" label="Website" :value="$company['website']" maxlength="255" placeholder="https://" />
                <div class="sm:col-span-2"><x-super-admin.button type="submit" icon="check-circle" busy-label="Saving…">Save company details</x-super-admin.button></div>
            </form>
        </x-super-admin.card>

        <x-super-admin.card title="Logo" description="PNG, JPEG or WebP up to 1 MB. It is re-drawn on upload, which removes any hidden content." icon="sparkle" class="xl:col-span-4">
            <div class="flex items-center gap-4">
                <div class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white ring-1 ring-line">
                    @if ($logoVersion)
                        <img src="{{ route('super-admin.settings.logo.show', ['v' => $logoVersion]) }}" alt="Current company logo" class="size-full object-contain p-2">
                    @else
                        <x-super-admin.icon name="building" class="size-8 text-ink-3" />
                    @endif
                </div>
                <p class="text-sm text-ink-3">{{ $logoVersion ? 'Used in the sidebar and on PDF reports.' : 'No logo uploaded; the Foundrio mark is used.' }}</p>
            </div>
            <form method="POST" action="{{ route('super-admin.settings.logo.store') }}" enctype="multipart/form-data" class="mt-5 grid gap-3" data-submit-state>
                @csrf
                <x-super-admin.field name="logo" type="file" label="Upload a new logo" accept="image/png,image/jpeg,image/webp" required />
                <x-super-admin.button type="submit" variant="secondary" icon="upload" busy-label="Uploading…">Upload logo</x-super-admin.button>
            </form>
            @if ($logoVersion)
                <form method="POST" action="{{ route('super-admin.settings.logo.destroy') }}" class="mt-2" data-submit-state>
                    @csrf
                    @method('DELETE')
                    <x-super-admin.button type="submit" variant="ghost" icon="trash" size="sm" busy-label="Removing…">Remove logo</x-super-admin.button>
                </form>
            @endif
        </x-super-admin.card>

        <x-super-admin.card id="notifications" title="Notifications" description="What every active Super Admin is told about. Notifications arrive in the bell menu." icon="bell" class="xl:col-span-5">
            <form method="POST" action="{{ route('super-admin.settings.notifications') }}" class="grid gap-4" data-submit-state>
                @csrf
                @method('PUT')
                <div class="divide-y divide-line rounded-2xl bg-white/50 ring-1 ring-line">
                    <div class="px-4 py-3.5"><x-super-admin.checkbox style="switch" with-hidden name="security_alerts" id="notify-security" label="Security alerts" hint="When sign-in to an address is locked after repeated failed attempts." :checked="$notifications['security_alerts']" /></div>
                    <div class="px-4 py-3.5"><x-super-admin.checkbox style="switch" with-hidden name="project_approvals" id="notify-projects" label="Projects awaiting approval" hint="When an administrator creates a project." :checked="$notifications['project_approvals']" /></div>
                    <div class="px-4 py-3.5"><x-super-admin.checkbox style="switch" with-hidden name="email_copies" id="notify-email" label="Email copies" hint="Also email each notification to every Super Admin." :checked="$notifications['email_copies']" /></div>
                </div>
                <x-super-admin.button type="submit" icon="check-circle" busy-label="Saving…">Save notification settings</x-super-admin.button>
            </form>
        </x-super-admin.card>

        <x-super-admin.card id="mail" title="Email server" description="The SMTP server used for all application email: password reset codes, project inquiry emails and notifications." icon="mail-check" class="xl:col-span-7">
            <div @class(['mb-5 flex items-start gap-3 rounded-2xl p-4 text-sm ring-1', 'bg-success-soft/70 text-[#0b5c3b] ring-success/15' => $mail['in_use'], 'bg-white/55 text-ink-2 ring-line' => ! $mail['in_use']])>
                <x-super-admin.icon :name="$mail['in_use'] ? 'check-circle' : 'info'" class="mt-0.5 size-4.5 shrink-0" />
                <p>{{ $mail['in_use'] ? 'Email is sent through the server below.' : 'Email uses the server configured on the host (mailer “'.$defaultMailer.'”). Fill in and switch on the server below to use it instead.' }}</p>
            </div>

            <form method="POST" action="{{ route('super-admin.settings.mail') }}" class="grid gap-5 sm:grid-cols-2" data-submit-state autocomplete="off">
                @csrf
                @method('PUT')
                <div class="sm:col-span-2 rounded-2xl bg-white/50 px-4 py-3.5 ring-1 ring-line">
                    <x-super-admin.checkbox style="switch" with-hidden name="enabled" id="mail-enabled" label="Use this server" hint="Needs at least a host and a sender address." :checked="$mail['enabled']" />
                </div>
                <x-super-admin.field name="host" label="SMTP host" :value="$mail['host']" maxlength="255" placeholder="smtp.gmail.com" />
                <div class="grid grid-cols-2 gap-3">
                    <x-super-admin.field name="port" type="number" label="Port" :value="$mail['port']" required min="1" max="65535" />
                    <x-super-admin.select name="encryption" label="Encryption" :options="['tls' => 'STARTTLS', 'ssl' => 'SSL/TLS', 'none' => 'None']" :selected="$mail['encryption']" required />
                </div>
                <x-super-admin.field name="username" label="Username" :value="$mail['username']" maxlength="255" autocomplete="off" />
                <div>
                    <x-super-admin.field name="password" type="password" label="Password" maxlength="255" autocomplete="new-password" :placeholder="$mail['has_password'] ? '•••••••• (stored)' : 'Not set'" :hint="$mail['has_password'] ? 'Stored encrypted and never shown. Leave empty to keep it.' : 'Stored encrypted and never shown again.'" />
                    @if ($mail['has_password'])
                        <x-super-admin.checkbox class="mt-2" name="forget_password" id="mail-forget-password" label="Remove the stored password" />
                    @endif
                </div>
                <x-super-admin.field name="from_address" type="email" label="Sender address" :value="$mail['from_address']" maxlength="255" />
                <x-super-admin.field name="from_name" label="Sender name" :value="$mail['from_name']" maxlength="120" placeholder="Company name" />
                <div class="sm:col-span-2 flex flex-wrap items-center gap-3">
                    <x-super-admin.button type="submit" icon="check-circle" busy-label="Saving…">Save email settings</x-super-admin.button>
                    <span class="text-xs text-ink-3">Requires a recent password confirmation.</span>
                </div>
            </form>

            <form method="POST" action="{{ route('super-admin.settings.mail.test') }}" class="mt-5 flex flex-wrap items-center gap-3 border-t border-line pt-5" data-submit-state>
                @csrf
                <x-super-admin.button type="submit" variant="secondary" icon="mail-check" busy-label="Sending…">Send a test email to me</x-super-admin.button>
                <span class="text-xs text-ink-3">Uses the saved settings, even before the server is switched on.</span>
                @error('mail_test')
                    <p class="w-full text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </form>
        </x-super-admin.card>
    </div>
@endsection
