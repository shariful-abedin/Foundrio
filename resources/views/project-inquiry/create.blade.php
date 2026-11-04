@php
    $email = $company['emails'][0] ?? null;
    $selectedContactMethod = old('preferred_contact_method', \App\Enums\ContactMethod::Email->value);
@endphp

@extends('layouts.site', [
    'title' => $page['meta']['title'],
    'description' => $page['meta']['description'],
])

@section('content')
    <x-page-header :eyebrow="$page['eyebrow']" :title="$page['title']" :intro="$page['intro']" />

    <section id="inquiry-form" class="relative bg-ink pb-20 text-paper sm:pb-24 lg:pb-32" aria-labelledby="inquiry-form-title">
        <div class="container-site pointer-events-none absolute inset-0" aria-hidden="true">
            <div class="grid-lines h-full w-full"></div>
        </div>

        <div class="container-site relative grid gap-14 lg:grid-cols-12 lg:gap-8">
            <div class="lg:col-span-8">
                <div class="border border-paper/10 bg-charcoal p-6 sm:p-10 lg:p-12" data-reveal>
                    <div class="border-b border-paper/10 pb-8">
                        <h2 id="inquiry-form-title" class="font-display text-[clamp(1.6rem,3vw,2.25rem)] leading-tight font-medium tracking-[-0.02em]">{{ $page['form_title'] }}</h2>
                        <p class="mt-3 text-sm leading-relaxed text-paper/60">{{ $page['form_intro'] }}</p>
                    </div>

                    @if (in_array(session('status'), ['project-inquiry-submitted', 'project-inquiry-confirmation-failed'], true))
                        <x-form.alert tone="dark" class="mt-8 flex gap-4">
                            <x-icon name="quality" class="mt-0.5 size-5 shrink-0 text-brass" />
                            <div>
                                <p class="font-display text-lg leading-snug font-medium">{{ $page['success']['title'] }}</p>
                                <p class="mt-1 text-paper/70">{{ session('status') === 'project-inquiry-confirmation-failed' ? $page['success']['confirmation_failed'] : $page['success']['text'] }}</p>
                            </div>
                        </x-form.alert>
                    @endif

                    @if (session('status') === 'project-inquiry-failed')
                        <x-form.alert type="error" tone="dark" class="mt-8">{{ $page['failed'] }}</x-form.alert>
                    @elseif ($errors->any())
                        <x-form.alert type="error" tone="dark" class="mt-8">{{ $page['error_summary'] }}</x-form.alert>
                    @endif

                    <form method="POST" action="{{ route('project-inquiry.store') }}" class="mt-10 grid gap-12" data-submit-state>
                        @csrf

                        <fieldset>
                            <legend class="flex w-full items-baseline gap-4 border-b border-paper/10 pb-4">
                                <span class="font-display text-xs text-brass">01</span>
                                <span class="text-xs font-medium tracking-[0.24em] uppercase">About you</span>
                            </legend>

                            <div class="mt-8 grid items-start gap-6 sm:grid-cols-2">
                                <x-form.input
                                    tone="dark"
                                    name="name"
                                    label="Full name"
                                    :value="old('name')"
                                    placeholder="e.g. Ayesha Rahman"
                                    required
                                    maxlength="120"
                                    autocomplete="name"
                                />

                                <x-form.input
                                    tone="dark"
                                    name="email"
                                    type="email"
                                    label="Email address"
                                    :value="old('email')"
                                    placeholder="you@example.com"
                                    required
                                    maxlength="190"
                                    autocomplete="email"
                                    autocapitalize="none"
                                    spellcheck="false"
                                />

                                <x-form.input
                                    tone="dark"
                                    name="phone"
                                    type="tel"
                                    label="Phone number (optional)"
                                    :value="old('phone')"
                                    placeholder="e.g. +880 1XXX-XXXXXX"
                                    hint="Required if you would like us to call you."
                                    maxlength="30"
                                    autocomplete="tel"
                                />

                                <x-form.input
                                    tone="dark"
                                    name="company"
                                    label="Company / organization (optional)"
                                    :value="old('company')"
                                    placeholder="e.g. Rahman Holdings Ltd."
                                    maxlength="150"
                                    autocomplete="organization"
                                />
                            </div>
                        </fieldset>

                        <fieldset>
                            <legend class="flex w-full items-baseline gap-4 border-b border-paper/10 pb-4">
                                <span class="font-display text-xs text-brass">02</span>
                                <span class="text-xs font-medium tracking-[0.24em] uppercase">Your project</span>
                            </legend>

                            <div class="mt-8 grid items-start gap-6 sm:grid-cols-2">
                                <x-form.select
                                    tone="dark"
                                    name="project_type"
                                    label="Project type"
                                    :options="$projectTypes"
                                    :selected="old('project_type')"
                                    placeholder="Select a project type"
                                    required
                                />

                                <x-form.input
                                    tone="dark"
                                    name="subject"
                                    label="Project title"
                                    :value="old('subject')"
                                    placeholder="e.g. Six-storey family residence"
                                    required
                                    maxlength="200"
                                />

                                <div class="sm:col-span-2">
                                    <x-form.input
                                        tone="dark"
                                        name="project_location"
                                        label="Project location"
                                        :value="old('project_location')"
                                        placeholder="e.g. Plot 12, Road 5, Bashundhara R/A, Dhaka"
                                        hint="The site address, or the area or city if there is no address yet."
                                        required
                                        maxlength="255"
                                        autocomplete="street-address"
                                    />
                                </div>

                                <div class="sm:col-span-2">
                                    <x-form.textarea
                                        tone="dark"
                                        name="message"
                                        label="Project description"
                                        :value="old('message')"
                                        rows="6"
                                        placeholder="Describe the site, the size and use of the building, and anything else we should know."
                                        hint="Up to 5,000 characters."
                                        required
                                        maxlength="5000"
                                    />
                                </div>

                                <x-form.select
                                    tone="dark"
                                    name="budget"
                                    label="Estimated budget"
                                    :options="$budgets"
                                    :selected="old('budget')"
                                    placeholder="Select a budget range"
                                    required
                                />

                                <x-form.input
                                    tone="dark"
                                    name="expected_start_date"
                                    type="date"
                                    label="Expected start date (optional)"
                                    :value="old('expected_start_date')"
                                    :min="today()->toDateString()"
                                />
                            </div>
                        </fieldset>

                        <fieldset @error('preferred_contact_method') aria-describedby="preferred_contact_method-error" @enderror>
                            <legend class="flex w-full items-baseline gap-4 border-b border-paper/10 pb-4">
                                <span class="font-display text-xs text-brass">03</span>
                                <span class="text-xs font-medium tracking-[0.24em] uppercase">Preferred contact method</span>
                            </legend>

                            <div class="mt-8 grid gap-3 sm:grid-cols-2">
                                @foreach ($contactMethods as $method)
                                    <label class="group flex min-h-13 cursor-pointer items-center gap-4 border border-paper/15 bg-paper/4 px-4 py-3 transition-colors hover:border-paper/35 has-checked:border-brass has-checked:bg-brass/10">
                                        <input
                                            type="radio"
                                            name="preferred_contact_method"
                                            value="{{ $method->value }}"
                                            class="size-4 shrink-0 cursor-pointer accent-brass"
                                            required
                                            @checked($selectedContactMethod === $method->value)
                                        >
                                        <x-icon :name="$method->icon()" class="size-4 shrink-0 text-paper/55 transition-colors group-has-checked:text-brass" />
                                        <span class="text-sm font-medium">{{ $method->label() }}</span>
                                    </label>
                                @endforeach
                            </div>

                            @error('preferred_contact_method')
                                <p id="preferred_contact_method-error" class="mt-2 text-sm leading-relaxed text-red-300">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        <div class="border-t border-paper/10 pt-8">
                            <x-form.submit variant="primary" busy-label="Sending…" class="sm:w-auto">{{ $page['submit'] }}</x-form.submit>
                        </div>
                    </form>
                </div>
            </div>

            <aside class="lg:col-span-4 lg:col-start-9" aria-labelledby="next-steps-title">
                <div class="lg:sticky lg:top-28">
                    <h2 id="next-steps-title" class="eyebrow text-brass" data-reveal>{{ $page['steps_title'] }}</h2>

                    <ol class="mt-8 border-t border-paper/10">
                        @foreach ($page['steps'] as $step)
                            <li class="grid grid-cols-[2.5rem_1fr] border-b border-paper/10 py-6" data-reveal data-reveal-delay="{{ $loop->iteration }}">
                                <span class="font-display text-xs leading-7 text-brass">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <div>
                                    <h3 class="font-display text-lg leading-7 font-medium">{{ $step['title'] }}</h3>
                                    <p class="mt-2 text-sm leading-relaxed text-paper/65">{{ $step['text'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>

                    @if ($company['phone'] || $email)
                        <div class="mt-10" data-reveal>
                            <h2 class="text-[0.7rem] font-medium tracking-[0.24em] text-paper/55 uppercase">{{ $page['direct_title'] }}</h2>
                            <dl class="mt-5 grid gap-4">
                                @if ($company['phone'])
                                    <div>
                                        <dt class="sr-only">Phone</dt>
                                        <dd>
                                            <a href="tel:{{ $company['phoneInternational'] }}" class="inline-flex items-center gap-3 font-display text-xl font-medium transition-colors hover:text-brass">
                                                <x-icon name="phone" class="size-4 shrink-0 text-brass" />
                                                {{ $company['phone'] }}
                                            </a>
                                        </dd>
                                    </div>
                                @endif
                                @if ($email)
                                    <div>
                                        <dt class="sr-only">Email</dt>
                                        <dd>
                                            <a href="mailto:{{ $email }}" class="inline-flex items-center gap-3 font-display text-lg font-medium break-all transition-colors hover:text-brass">
                                                <x-icon name="mail" class="size-4 shrink-0 text-brass" />
                                                {{ $email }}
                                            </a>
                                        </dd>
                                    </div>
                                @endif
                            </dl>
                        </div>
                    @endif
                </div>
            </aside>
        </div>
    </section>
@endsection
