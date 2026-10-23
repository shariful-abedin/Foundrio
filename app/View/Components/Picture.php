<?php

namespace App\View\Components;

use App\Support\ImageManifest;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Responsive <picture> for an image registered with `php artisan site:image`:
 * a WebP srcset across all generated widths, a JPEG fallback, and intrinsic
 * dimensions so the browser can reserve layout space before it loads.
 *
 * `deferred` images ship their sources in data attributes and are only
 * requested after the page has loaded (see resources/js/site/deferred-images.js),
 * keeping them from competing with above-the-fold content.
 */
class Picture extends Component
{
    public ?string $srcset = null;

    public ?string $fallback = null;

    public ?int $width = null;

    public ?int $height = null;

    public function __construct(
        ImageManifest $manifest,
        public string $name,
        public string $alt = '',
        public string $sizes = '100vw',
        public string $loading = 'lazy',
        public ?string $fetchpriority = null,
        public string $imgClass = '',
        public bool $deferred = false,
    ) {
        $entry = $manifest->get($name);

        if ($entry === null) {
            return;
        }

        $this->srcset = $manifest->srcset($name);
        $this->fallback = $manifest->url($name, $entry['fallback'], 'jpg');
        $this->width = $entry['width'];
        $this->height = $entry['height'];
    }

    public function shouldRender(): bool
    {
        return $this->srcset !== null;
    }

    public function render(): View|Closure|string
    {
        return view('components.picture');
    }
}
