@php
    $home = route('home');
    $data = app(\App\Support\FoundrioData::class);
    $company = $data->company();
    $hours = config('site.office.hours');
    $navigation = config('site.navigation');
    $serviceGroups = collect($data->serviceGroups())->pluck('group');
    $social = array_filter([
        'facebook' => ['label' => 'Facebook', 'url' => $company['facebookUrl']],
    ], fn (array $profile): bool => $profile['url'] !== null);
@endphp

<footer class="bg-charcoal text-paper" aria-labelledby="footer-heading">
    <h2 id="footer-heading" class="sr-only">Site footer</h2>

    <div class="container-site pt-20 pb-10 lg:pt-24">
        <div class="grid gap-14 sm:grid-cols-2 lg:grid-cols-12 lg:gap-8">
            <div class="sm:col-span-2 lg:col-span-4">
                <a href="{{ $home }}#top" aria-label="{{ config('site.name') }} — back to the top of the homepage">
                    <x-site.logo size="lg" />
                </a>
                <p class="mt-6 max-w-sm text-[0.95rem] leading-relaxed text-paper/65">{{ config('site.description') }}</p>

                @if ($social !== [])
                    <ul class="mt-8 flex gap-3" aria-label="Social media">
                        @foreach ($social as $network => $profile)
                            <li>
                                <a href="{{ $profile['url'] }}" class="grid size-11 place-items-center border border-paper/15 text-paper/75 transition-colors hover:border-brass hover:text-brass" rel="noopener noreferrer" target="_blank">
                                    <x-icon :name="$network" class="size-[1.15rem]" />
                                    <span class="sr-only">{{ $profile['label'] }} (opens in a new tab)</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <nav class="lg:col-span-2 lg:col-start-6" aria-labelledby="footer-explore">
                <h3 id="footer-explore" class="text-xs font-medium tracking-[0.22em] text-paper/50 uppercase">Explore</h3>
                <ul class="mt-6 grid gap-3 text-[0.95rem]">
                    @foreach ($navigation as $item)
                        <li><a href="{{ isset($item['route']) ? route($item['route']) : $home.'#'.$item['anchor'] }}" class="text-paper/75 transition-colors hover:text-paper">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>

            <div class="lg:col-span-2">
                <h3 class="text-xs font-medium tracking-[0.22em] text-paper/50 uppercase">Services</h3>
                <ul class="mt-6 grid gap-3 text-[0.95rem]">
                    @foreach ($serviceGroups as $group)
                        <li><a href="{{ $home }}#services" class="text-paper/75 transition-colors hover:text-paper">{{ $group }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div class="sm:col-span-2 lg:col-span-3 lg:col-start-10">
                <h3 class="text-xs font-medium tracking-[0.22em] text-paper/50 uppercase">Contact</h3>
                <address class="mt-6 grid gap-4 text-[0.95rem] not-italic text-paper/75">
                    @if ($company['address'])
                        @if ($company['mapUrl'])
                            <a href="{{ $company['mapUrl'] }}" class="flex gap-3 transition-colors hover:text-paper" rel="noopener noreferrer" target="_blank">
                                <x-icon name="pin" class="mt-0.5 size-4 shrink-0 text-brass" />
                                <span>{{ $company['address'] }}<span class="sr-only"> (map, opens in a new tab)</span></span>
                            </a>
                        @else
                            <p class="flex gap-3">
                                <x-icon name="pin" class="mt-0.5 size-4 shrink-0 text-brass" />
                                <span>{{ $company['address'] }}</span>
                            </p>
                        @endif
                    @endif
                    @if ($company['phone'])
                        <a href="tel:{{ $company['phoneInternational'] }}" class="flex gap-3 transition-colors hover:text-paper">
                            <x-icon name="phone" class="mt-0.5 size-4 shrink-0 text-brass" />
                            <span>{{ $company['phone'] }}</span>
                        </a>
                    @endif
                    @foreach ($company['emails'] as $email)
                        <a href="mailto:{{ $email }}" class="flex gap-3 break-all transition-colors hover:text-paper">
                            <x-icon name="mail" class="mt-0.5 size-4 shrink-0 text-brass" />
                            <span>{{ $email }}</span>
                        </a>
                    @endforeach
                    @if ($hours)
                        <p class="flex gap-3">
                            <x-icon name="clock" class="mt-0.5 size-4 shrink-0 text-brass" />
                            <span>{{ $hours }}</span>
                        </p>
                    @endif
                </address>
            </div>
        </div>

        <div class="mt-20 flex flex-col gap-4 border-t border-paper/10 pt-8 text-sm text-paper/55 md:flex-row md:items-center md:justify-between">
            <p>&copy; {{ now()->year }} {{ $company['name'] }}. All rights reserved.</p>
            <ul class="flex flex-wrap gap-x-8 gap-y-2">
                @foreach (config('site.legal_links') as $link)
                    <li>
                        @if ($link['route'])
                            <a href="{{ route($link['route']) }}" class="transition-colors hover:text-paper">{{ $link['label'] }}</a>
                        @else
                            <span title="Coming soon">{{ $link['label'] }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</footer>
