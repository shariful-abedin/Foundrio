<picture {{ $attributes }} @if ($deferred) data-deferred-picture @endif>
    @if ($deferred)
        <source type="image/webp" data-srcset="{{ $srcset }}" sizes="{{ $sizes }}">
        <img
            src="data:image/gif;base64,R0lGODlhAQABAAAAACw="
            data-src="{{ $fallback }}"
            alt="{{ $alt }}"
            width="{{ $width }}"
            height="{{ $height }}"
            decoding="async"
            class="{{ $imgClass }}"
        >
    @else
        <source type="image/webp" srcset="{{ $srcset }}" sizes="{{ $sizes }}">
        <img
            src="{{ $fallback }}"
            alt="{{ $alt }}"
            width="{{ $width }}"
            height="{{ $height }}"
            loading="{{ $loading }}"
            decoding="async"
            @if ($fetchpriority) fetchpriority="{{ $fetchpriority }}" @endif
            class="{{ $imgClass }}"
        >
    @endif
</picture>
