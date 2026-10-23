@props([
    'eyebrow' => null,
    'title' => [],
    'headingId' => null,
    'tone' => 'light',
])

<div {{ $attributes }}>
    @if ($eyebrow)
        <p @class(['eyebrow', 'text-brass' => $tone === 'dark', 'text-brass-deep' => $tone !== 'dark']) data-reveal>{{ $eyebrow }}</p>
    @endif

    <h2 @if ($headingId) id="{{ $headingId }}" @endif class="heading-section mt-6" data-reveal data-reveal-delay="1">
        @foreach ((array) $title as $line)
            <span @class(['block', 'heading-accent' => ! $loop->first])>{{ $line }}</span>
        @endforeach
    </h2>
</div>
