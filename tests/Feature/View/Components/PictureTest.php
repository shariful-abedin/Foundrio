<?php

/*
 * Tests for App\View\Components\Picture: the <x-picture> component that shows a
 * responsive image (WebP sizes with a JPEG fallback) from the image manifest.
 *
 * Run: php artisan test tests/Feature/View/Components/PictureTest.php
 */

use App\Support\ImageManifest;
use App\View\Components\Picture;
use Illuminate\Support\Facades\Blade;

/**
 * An image manifest with a single image, "hero", in two sizes.
 */
function manifestWithHero(): ImageManifest
{
    return new class extends ImageManifest
    {
        public function all(): array
        {
            return ['hero' => ['widths' => [640, 1024], 'fallback' => 1024, 'width' => 1600, 'height' => 900]];
        }
    };
}

describe('Picture::__construct', function () {
    // Expected: a known image gets a WebP srcset for every width, a JPEG fallback and its real width and height.
    it('reads the sizes, fallback and dimensions of a known image', function () {
        $picture = new Picture(manifestWithHero(), name: 'hero', alt: 'Banani Tower');

        expect($picture->srcset)->toBe(asset('images/site/hero-640.webp').' 640w, '.asset('images/site/hero-1024.webp').' 1024w')
            ->and($picture->fallback)->toBe(asset('images/site/hero-1024.jpg'))
            ->and($picture->width)->toBe(1600)
            ->and($picture->height)->toBe(900);
    });

    // Expected: an unknown image leaves every image property empty instead of failing.
    it('leaves everything empty for an image that is not in the manifest', function () {
        $picture = new Picture(manifestWithHero(), name: 'missing');

        expect([$picture->srcset, $picture->fallback, $picture->width, $picture->height])->toBe([null, null, null, null]);
    });
});

describe('Picture::shouldRender', function () {
    // Expected: true for an image in the manifest.
    it('renders a known image', function () {
        expect((new Picture(manifestWithHero(), name: 'hero'))->shouldRender())->toBeTrue();
    });

    // Expected: false for an unknown image, so the page shows nothing rather than a broken image.
    it('renders nothing at all for an unknown image', function () {
        app()->instance(ImageManifest::class, manifestWithHero());

        expect((new Picture(manifestWithHero(), name: 'missing'))->shouldRender())->toBeFalse()
            ->and(trim(Blade::render('<x-picture name="missing" alt="Nothing here" />')))->toBe('');
    });
});
