@props([
    'image',
    'alt' => '',
    'sizes' => '100vw',
    'loading' => 'lazy',
    'imgClass' => '',
])

{{-- Image downloaded from foundrio-bd.com by `npm run scrape` (see App\Support\FoundrioData), served from public/ with the sizes WordPress published. --}}
<picture {{ $attributes }}>
    <img
        src="{{ asset($image['src']) }}"
        @if (count($image['srcset']) > 1)
            srcset="{{ collect($image['srcset'])->map(fn (array $candidate): string => asset($candidate['src']).' '.$candidate['width'].'w')->implode(', ') }}"
            sizes="{{ $sizes }}"
        @endif
        alt="{{ $alt }}"
        width="{{ $image['width'] }}"
        height="{{ $image['height'] }}"
        loading="{{ $loading }}"
        decoding="async"
        class="{{ $imgClass }}"
    >
</picture>
