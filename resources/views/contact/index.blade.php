@php($primaryEmail = $company['emails'][0] ?? null)

@extends('layouts.site', [
    'title' => $page['meta']['title'],
    'description' => $page['meta']['description'],
])

@section('content')
    <x-page-header :eyebrow="$page['eyebrow']" :title="$page['title']" :intro="$page['intro']">
        <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
            <x-button :href="route('project-inquiry.create')" variant="primary">{{ $page['project_button'] }}</x-button>
            @if ($primaryEmail)
                <x-button :href="'mailto:'.$primaryEmail.'?subject='.rawurlencode('New project enquiry')" variant="outline-light">{{ $page['button'] }}</x-button>
            @endif
        </div>
    </x-page-header>

    <section class="bg-paper py-16 sm:py-20 lg:py-28" aria-labelledby="details-title">
        <div class="container-site">
            <h2 id="details-title" class="eyebrow text-brass-deep">{{ $company['name'] }}</h2>

            <dl class="mt-10 grid gap-px border-y border-ink/12 bg-ink/12 sm:grid-cols-2 lg:grid-cols-[1.1fr_0.8fr_1.3fr_0.8fr]">
                @if ($company['address'])
                    <div class="bg-paper py-8 sm:pr-8 lg:py-10">
                        <dt class="flex items-center gap-3 text-[0.7rem] font-medium tracking-[0.24em] text-slate uppercase">
                            <x-icon name="pin" class="size-4 text-brass-deep" />
                            Visit
                        </dt>
                        <dd class="mt-5 font-display text-xl leading-snug font-medium">{{ $company['address'] }}</dd>
                        @if ($office['plus_code'])
                            <dd class="mt-2 text-sm text-slate">Plus code {{ $office['plus_code'] }}</dd>
                        @endif
                        @if ($company['mapUrl'])
                            <dd class="mt-6">
                                <a href="{{ $company['mapUrl'] }}" class="link-arrow text-ink" rel="noopener noreferrer" target="_blank">
                                    <span>Open in Google Maps<span class="sr-only"> (opens in a new tab)</span></span>
                                    <x-icon name="arrow-up-right" class="size-4 text-brass-deep" />
                                </a>
                            </dd>
                        @endif
                    </div>
                @endif

                @if ($company['phone'])
                    <div class="bg-paper py-8 sm:px-8 lg:py-10">
                        <dt class="flex items-center gap-3 text-[0.7rem] font-medium tracking-[0.24em] text-slate uppercase">
                            <x-icon name="phone" class="size-4 text-brass-deep" />
                            Call
                        </dt>
                        <dd class="mt-5">
                            <a href="tel:{{ $company['phoneInternational'] }}" class="font-display text-xl font-medium transition-colors hover:text-brass-deep">{{ $company['phone'] }}</a>
                        </dd>
                    </div>
                @endif

                @if ($company['emails'] !== [])
                    <div class="bg-paper py-8 sm:pr-8 lg:px-8 lg:py-10">
                        <dt class="flex items-center gap-3 text-[0.7rem] font-medium tracking-[0.24em] text-slate uppercase">
                            <x-icon name="mail" class="size-4 text-brass-deep" />
                            Email
                        </dt>
                        @foreach ($company['emails'] as $email)
                            <dd @class(['mt-5' => $loop->first, 'mt-2' => ! $loop->first])>
                                <a href="mailto:{{ $email }}" class="font-display text-lg font-medium break-all transition-colors hover:text-brass-deep">{{ $email }}</a>
                            </dd>
                        @endforeach
                    </div>
                @endif

                @if ($company['facebookUrl'] || $office['hours'])
                    <div class="bg-paper py-8 sm:px-8 lg:py-10">
                        @if ($company['facebookUrl'])
                            <dt class="flex items-center gap-3 text-[0.7rem] font-medium tracking-[0.24em] text-slate uppercase">
                                <x-icon name="facebook" class="size-4 text-brass-deep" />
                                Follow
                            </dt>
                            <dd class="mt-5">
                                <a href="{{ $company['facebookUrl'] }}" class="link-arrow text-ink" rel="noopener noreferrer" target="_blank">
                                    <span>Facebook<span class="sr-only"> (opens in a new tab)</span></span>
                                    <x-icon name="arrow-up-right" class="size-4 text-brass-deep" />
                                </a>
                            </dd>
                        @endif
                        @if ($office['hours'])
                            <dt @class(['flex items-center gap-3 text-[0.7rem] font-medium tracking-[0.24em] text-slate uppercase', 'mt-8' => $company['facebookUrl']])>
                                <x-icon name="clock" class="size-4 text-brass-deep" />
                                Hours
                            </dt>
                            <dd class="mt-5 text-base">{{ $office['hours'] }}</dd>
                        @endif
                    </div>
                @endif
            </dl>
        </div>
    </section>
@endsection
