@props([
    'title',
    'id' => null,
])

@php
    $headingId = ($id ?? str($title)->slug()).'-title';
@endphp

<section @if ($id) id="{{ $id }}" @endif aria-labelledby="{{ $headingId }}" {{ $attributes->class('scroll-mt-8 border border-paper/10 bg-charcoal p-6 sm:p-7 admin:rounded-xl admin:border-paper/8 admin:shadow-card') }}>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h2 id="{{ $headingId }}" class="text-[0.7rem] font-medium tracking-[0.22em] text-paper/55 uppercase admin:text-base admin:font-semibold admin:tracking-normal admin:text-paper admin:normal-case">{{ $title }}</h2>
        @isset($actions)
            <div class="flex items-center gap-4">{{ $actions }}</div>
        @endisset
    </div>

    <div class="mt-5">
        {{ $slot }}
    </div>
</section>
