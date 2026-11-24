<?php

/*
 * Tests for App\Support\ImageManifest: the registry of responsive website
 * images, where it is stored, and the URLs and srcset it builds (Phase 2, Group 3).
 *
 * Every test points the application's public folder at a new temporary
 * directory, so the real public/images/site/manifest.json is never read or
 * changed.
 *
 * Run: php artisan test tests/Feature/Support/ImageManifestTest.php
 */

use App\Support\ImageManifest;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->realManifestPath = public_path('images/site/manifest.json');
    $this->publicDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'g3-manifest-'.Str::random(10);
    File::ensureDirectoryExists($this->publicDirectory);
    $this->app->usePublicPath($this->publicDirectory);

    // Fixed site address, so the expected URLs do not depend on APP_URL.
    URL::forceRootUrl('http://foundrio.test');

    $this->writeManifest = function (array $entries): void {
        File::ensureDirectoryExists(dirname(ImageManifest::path()));
        File::put(ImageManifest::path(), json_encode($entries, JSON_THROW_ON_ERROR));
    };
});

afterEach(function () {
    File::deleteDirectory($this->publicDirectory);
});

describe('ImageManifest::path', function () {
    // Expected: <public folder>/images/site/manifest.json.
    it('points at manifest.json in the images/site folder of the public directory', function () {
        expect(ImageManifest::path())->toBe($this->publicDirectory.DIRECTORY_SEPARATOR.'images/site/manifest.json')
            ->and(ImageManifest::DIRECTORY)->toBe('images/site');
    });

    // Expected: the path changes with the application's public folder, and the test path is not the real manifest.
    it('follows the application\'s public folder instead of a fixed location', function () {
        $otherDirectory = $this->publicDirectory.DIRECTORY_SEPARATOR.'other-public';
        $this->app->usePublicPath($otherDirectory);

        expect(ImageManifest::path())->toBe($otherDirectory.DIRECTORY_SEPARATOR.'images/site/manifest.json')
            ->and(ImageManifest::path())->not->toBe($this->realManifestPath);
    });
});

describe('ImageManifest::all', function () {
    // Expected: an empty list when no manifest file exists yet, and no file is created by reading.
    it('is empty when the manifest file does not exist yet', function () {
        expect((new ImageManifest)->all())->toBe([])
            ->and(File::exists(ImageManifest::path()))->toBeFalse();
    });

    // Expected: every entry in the file, keyed by image name.
    it('returns every registered image from the file', function () {
        ($this->writeManifest)([
            'cta' => ['widths' => [640], 'width' => 900, 'height' => 600, 'fallback' => 640],
            'hero' => ['widths' => [640, 1024], 'width' => 1600, 'height' => 900, 'fallback' => 1024],
        ]);

        expect((new ImageManifest)->all())->toBe([
            'cta' => ['widths' => [640], 'width' => 900, 'height' => 600, 'fallback' => 640],
            'hero' => ['widths' => [640, 1024], 'width' => 1600, 'height' => 900, 'fallback' => 1024],
        ]);
    });

    // Expected: the file is read once per instance; a later change on disk is not seen by the same instance.
    it('reads the file only once per instance', function () {
        ($this->writeManifest)(['hero' => ['widths' => [640], 'width' => 800, 'height' => 600, 'fallback' => 640]]);
        $manifest = new ImageManifest;
        $manifest->all();

        ($this->writeManifest)([]);

        expect($manifest->all())->toHaveKey('hero')
            ->and((new ImageManifest)->all())->toBe([]);
    });

    // Expected: a JsonException for a manifest that is not valid JSON.
    it('refuses a damaged manifest file', function () {
        File::ensureDirectoryExists(dirname(ImageManifest::path()));
        File::put(ImageManifest::path(), '{"hero": {"widths": [640');

        expect(fn () => (new ImageManifest)->all())->toThrow(JsonException::class);
    });
});

describe('ImageManifest::get', function () {
    // Expected: the widths, dimensions and fallback width recorded for "hero".
    it('returns the entry of a registered image', function () {
        ($this->writeManifest)(['hero' => ['widths' => [640, 1024], 'width' => 1600, 'height' => 900, 'fallback' => 1024]]);

        expect((new ImageManifest)->get('hero'))->toBe(['widths' => [640, 1024], 'width' => 1600, 'height' => 900, 'fallback' => 1024]);
    });

    // Expected: null for a name that is not registered, and null when there is no manifest at all.
    it('returns null for an image that is not registered', function () {
        expect((new ImageManifest)->get('hero'))->toBeNull();

        ($this->writeManifest)(['hero' => ['widths' => [640], 'width' => 800, 'height' => 600, 'fallback' => 640]]);

        expect((new ImageManifest)->get('Hero'))->toBeNull()
            ->and((new ImageManifest)->get('hero-architecture'))->toBeNull();
    });
});

describe('ImageManifest::put', function () {
    // Expected: the folder is created, the entry is saved, and a new instance reads it back from the file.
    it('creates the folder and saves the entry to the file', function () {
        (new ImageManifest)->put('hero', ['widths' => [640, 1024], 'width' => 1600, 'height' => 900, 'fallback' => 1024]);

        expect(File::exists(ImageManifest::path()))->toBeTrue()
            ->and((new ImageManifest)->get('hero'))->toBe(['widths' => [640, 1024], 'width' => 1600, 'height' => 900, 'fallback' => 1024]);
    });

    // Expected: existing entries are kept, names are sorted alphabetically, and the file is readable JSON with unescaped slashes ending in a newline.
    it('keeps the other entries and stores the names in alphabetical order', function () {
        ($this->writeManifest)(['team' => ['widths' => [640], 'width' => 800, 'height' => 600, 'fallback' => 640]]);

        $manifest = new ImageManifest;
        $manifest->put('about/office', ['widths' => [400], 'width' => 400, 'height' => 300, 'fallback' => 400]);
        $manifest->put('cta', ['widths' => [640], 'width' => 900, 'height' => 600, 'fallback' => 640]);

        $contents = File::get(ImageManifest::path());

        expect(array_keys(json_decode($contents, true)))->toBe(['about/office', 'cta', 'team'])
            ->and($contents)->toContain('"about/office"')
            ->and($contents)->toEndWith('}'.PHP_EOL);
    });

    // Expected: putting an existing name replaces its entry, and the same instance returns the new entry at once.
    it('replaces the entry of an image that is generated again', function () {
        $manifest = new ImageManifest;
        $manifest->put('hero', ['widths' => [640], 'width' => 800, 'height' => 600, 'fallback' => 640]);

        $manifest->put('hero', ['widths' => [400, 800], 'width' => 1200, 'height' => 800, 'fallback' => 800]);

        expect($manifest->get('hero'))->toBe(['widths' => [400, 800], 'width' => 1200, 'height' => 800, 'fallback' => 800])
            ->and(array_keys((new ImageManifest)->all()))->toBe(['hero']);
    });
});

describe('ImageManifest::url', function () {
    // Expected: http://foundrio.test/images/site/hero-640.webp.
    it('builds the address of a WebP variant by default', function () {
        expect((new ImageManifest)->url('hero', 640))->toBe('http://foundrio.test/images/site/hero-640.webp');
    });

    // Expected: http://foundrio.test/images/site/hero-architecture-1024.jpg.
    it('uses the requested file extension', function () {
        expect((new ImageManifest)->url('hero-architecture', 1024, 'jpg'))->toBe('http://foundrio.test/images/site/hero-architecture-1024.jpg');
    });
});

describe('ImageManifest::srcset', function () {
    // Expected: "…/hero-640.webp 640w, …/hero-1024.webp 1024w, …/hero-1600.webp 1600w", in the recorded order.
    it('lists every generated WebP width with its w descriptor', function () {
        ($this->writeManifest)(['hero' => ['widths' => [640, 1024, 1600], 'width' => 2000, 'height' => 1000, 'fallback' => 1024]]);

        expect((new ImageManifest)->srcset('hero'))->toBe(
            'http://foundrio.test/images/site/hero-640.webp 640w, '
            .'http://foundrio.test/images/site/hero-1024.webp 1024w, '
            .'http://foundrio.test/images/site/hero-1600.webp 1600w'
        );
    });

    // Expected: a single entry without a comma for one width, and null for an unregistered image.
    it('handles a single width and returns null for an unknown image', function () {
        ($this->writeManifest)(['cta' => ['widths' => [640], 'width' => 640, 'height' => 480, 'fallback' => 640]]);
        $manifest = new ImageManifest;

        expect($manifest->srcset('cta'))->toBe('http://foundrio.test/images/site/cta-640.webp 640w')
            ->and($manifest->srcset('missing'))->toBeNull();
    });
});

describe('ImageManifest::fallbackUrl', function () {
    // Expected: the JPEG at the recorded fallback width (1024), not the largest WebP width.
    it('points at the JPEG of the recorded fallback width', function () {
        ($this->writeManifest)(['hero' => ['widths' => [640, 1024, 1600], 'width' => 2000, 'height' => 1000, 'fallback' => 1024]]);

        expect((new ImageManifest)->fallbackUrl('hero'))->toBe('http://foundrio.test/images/site/hero-1024.jpg');
    });

    // Expected: null for an image that is not in the manifest.
    it('returns null for an image that is not registered', function () {
        ($this->writeManifest)(['hero' => ['widths' => [640], 'width' => 800, 'height' => 600, 'fallback' => 640]]);

        expect((new ImageManifest)->fallbackUrl('missing'))->toBeNull();
    });
});
