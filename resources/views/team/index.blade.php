@php($officeEmail = $company['emails'][0] ?? null)

@extends('layouts.site', [
    'title' => $page['meta']['title'],
    'description' => $page['meta']['description'],
])

@section('content')
    <x-page-header :eyebrow="$page['eyebrow']" :title="$page['title']" :intro="$page['intro']" />

    <section class="bg-paper py-16 sm:py-20 lg:py-28" aria-labelledby="members-title">
        <div class="container-site">
            <h2 id="members-title" class="sr-only">Team members</h2>

            <ul class="grid gap-x-6 gap-y-14 sm:grid-cols-2 lg:grid-cols-3 lg:gap-x-8 xl:grid-cols-4">
                @foreach ($members as $member)
                    <li data-reveal data-reveal-delay="{{ $loop->index % 4 }}">
                        <article class="group">
                            <div class="aspect-[395/342] overflow-hidden bg-bone">
                                @if ($member['photo'])
                                    {{-- Decorative: the name follows directly below. --}}
                                    <x-photo
                                        :image="$member['photo']"
                                        sizes="(min-width: 1280px) 22vw, (min-width: 1024px) 30vw, (min-width: 640px) 46vw, 100vw"
                                        class="h-full w-full"
                                        img-class="h-full w-full object-cover transition-[scale] duration-[1400ms] ease-architect group-hover:scale-105"
                                    />
                                @endif
                            </div>

                            <h3 class="mt-5 font-display text-[1.3rem] leading-tight font-medium tracking-tight">{{ $member['name'] }}</h3>
                            @if ($member['role'])
                                <p class="mt-2 text-[0.7rem] leading-relaxed font-medium tracking-[0.2em] text-brass-deep uppercase">{{ $member['role'] }}</p>
                            @endif

                            {{-- Personal details are not published; fall back to the office inbox. --}}
                            <div class="mt-5 grid gap-2 text-sm">
                                @if ($member['email'])
                                    <a href="mailto:{{ $member['email'] }}" class="break-all text-slate transition-colors hover:text-ink">{{ $member['email'] }}</a>
                                @endif
                                @if ($member['phone'])
                                    <a href="tel:{{ $member['phone'] }}" class="text-slate transition-colors hover:text-ink">{{ $member['phone'] }}</a>
                                @endif
                                @if (! $member['email'] && ! $member['phone'] && $officeEmail)
                                    <a href="mailto:{{ $officeEmail }}?subject={{ rawurlencode('Attention: '.$member['name']) }}" class="link-arrow text-ink">
                                        <span>Contact via office<span class="sr-only"> — {{ $member['name'] }}</span></span>
                                        <x-icon name="mail" class="size-4 text-brass-deep" />
                                    </a>
                                @endif
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>

            <div class="mt-20 flex flex-col gap-6 border-t border-ink/12 pt-10 lg:flex-row lg:items-center lg:justify-between">
                <p class="flex max-w-xl items-start gap-3 text-base leading-relaxed text-slate">
                    <x-icon name="info" class="mt-1 size-4 shrink-0 text-brass-deep" />
                    <span>{{ $page['contact_note'] }}</span>
                </p>
                {{-- Office details come from the company data file (resources/data/foundrio.json). --}}
                <address class="grid gap-3 not-italic lg:justify-items-end">
                    @if ($company['address'])
                        <p class="flex items-start gap-3 text-base leading-relaxed text-slate">
                            <x-icon name="pin" class="mt-1 size-4 shrink-0 text-brass-deep" />
                            <span>{{ $company['address'] }}</span>
                        </p>
                    @endif
                    <div class="flex flex-wrap gap-x-10 gap-y-3 font-display text-lg font-medium lg:justify-end">
                        @if ($company['phone'])
                            <a href="tel:{{ $company['phoneInternational'] }}" class="transition-colors hover:text-brass-deep">{{ $company['phone'] }}</a>
                        @endif
                        @foreach ($company['emails'] as $email)
                            <a href="mailto:{{ $email }}" class="break-all transition-colors hover:text-brass-deep">{{ $email }}</a>
                        @endforeach
                    </div>
                </address>
            </div>
        </div>
    </section>
@endsection
