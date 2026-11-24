<?php

/*
 * Tests for App\Console\Commands\GenerateResponsiveImage (php artisan site:image):
 * input checks, the width list, resizing, cropping, EXIF orientation and the
 * clean-up of earlier variants (Phase 2, Group 3).
 *
 * Every test points the application's public folder at a new temporary
 * directory, so the real public/images/site folder and its manifest are never
 * read, written or deleted.
 *
 * Run: php artisan test tests/Feature/Console/Commands/GenerateResponsiveImageStepsTest.php
 */

use App\Support\ImageManifest;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->workDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'g3-site-image-'.Str::random(10);
    File::ensureDirectoryExists($this->workDirectory.'/sources');
    $this->app->usePublicPath($this->workDirectory.'/public');
    $this->directory = public_path(ImageManifest::DIRECTORY);

    /*
     * Writes a test picture. $bands lists [red, green, blue] colours painted as
     * equal vertical stripes (left to right), or horizontal stripes (top to
     * bottom) when $horizontal is true.
     */
    $this->makeImage = function (int $width, int $height, string $format = 'jpg', array $bands = [[120, 110, 100]], bool $horizontal = false): string {
        $image = imagecreatetruecolor($width, $height);
        $count = count($bands);

        foreach ($bands as $index => [$red, $green, $blue]) {
            $colour = imagecolorallocate($image, $red, $green, $blue);
            $horizontal
                ? imagefilledrectangle($image, 0, intdiv($height * $index, $count), $width - 1, intdiv($height * ($index + 1), $count) - 1, $colour)
                : imagefilledrectangle($image, intdiv($width * $index, $count), 0, intdiv($width * ($index + 1), $count) - 1, $height - 1, $colour);
        }

        $path = $this->workDirectory.'/sources/'.Str::random(8).'.'.$format;
        match ($format) {
            'png' => imagepng($image, $path),
            'gif' => imagegif($image, $path),
            default => imagejpeg($image, $path, 95),
        };

        return $path;
    };

    // Adds an EXIF block with the given Orientation tag (1–8) to a JPEG, as a camera would.
    $this->withOrientation = function (string $jpeg, int $orientation): string {
        $tiff = 'II'.pack('v', 42).pack('V', 8)
            .pack('v', 1)
            .pack('v', 0x0112).pack('v', 3).pack('V', 1).pack('v', $orientation).pack('v', 0)
            .pack('V', 0);
        $segment = "Exif\0\0".$tiff;
        $contents = (string) file_get_contents($jpeg);
        file_put_contents($jpeg, substr($contents, 0, 2)."\xFF\xE1".pack('n', strlen($segment) + 2).$segment.substr($contents, 2));

        return $jpeg;
    };

    // The [red, green, blue] colour of one pixel of a generated file.
    $this->pixel = function (string $path, int $x, int $y): array {
        $image = imagecreatefromstring((string) file_get_contents($path));
        $colour = imagecolorat($image, $x, $y);

        return [($colour >> 16) & 0xFF, ($colour >> 8) & 0xFF, $colour & 0xFF];
    };

    $this->generatedFiles = fn (): array => collect(File::files($this->directory))
        ->map(fn (SplFileInfo $file): string => $file->getFilename())
        ->sort()
        ->values()
        ->all();
});

afterEach(function () {
    File::deleteDirectory($this->workDirectory);
});

describe('GenerateResponsiveImage::handle', function () {
    // Expected: a GIF is refused with "Only JPEG, PNG and WebP sources are supported." and nothing is written or registered.
    it('refuses image types other than JPEG, PNG and WebP', function () {
        $source = ($this->makeImage)(800, 600, 'gif');

        $this->artisan('site:image', ['source' => $source, 'name' => 'hero'])
            ->expectsOutputToContain('Only JPEG, PNG and WebP sources are supported.')
            ->assertFailed();

        expect(File::exists(ImageManifest::path()))->toBeFalse()
            ->and(File::isDirectory($this->directory))->toBeFalse();
    });

    // Expected: a path that does not exist is refused as "not a readable image" and nothing is written.
    it('refuses a source file that does not exist', function () {
        $missing = $this->workDirectory.'/sources/does-not-exist.jpg';

        $this->artisan('site:image', ['source' => $missing, 'name' => 'hero'])
            ->expectsOutputToContain('is not a readable image.')
            ->assertFailed();

        expect(File::exists(ImageManifest::path()))->toBeFalse();
    });

    // Expected: when every requested width is wider than the 500-pixel source, one 500-pixel WebP and a 500-pixel JPEG fallback are made.
    it('uses the source width when every requested width would upscale', function () {
        $source = ($this->makeImage)(500, 300);

        $this->artisan('site:image', ['source' => $source, 'name' => 'cta', '--widths' => '640,1024'])->assertSuccessful();

        expect(($this->generatedFiles)())->toBe(['cta-500.jpg', 'cta-500.webp', 'manifest.json'])
            ->and((new ImageManifest)->get('cta'))->toBe(['widths' => [500], 'width' => 500, 'height' => 300, 'fallback' => 500]);
    });

    // Expected: the name "Hero Shot 2026" is stored as "hero-shot-2026"; duplicate, blank, zero, negative and non-numeric widths are dropped and the rest sorted: [400, 800].
    it('turns the name into a slug and cleans up the list of widths', function () {
        $source = ($this->makeImage)(1000, 500);

        $this->artisan('site:image', ['source' => $source, 'name' => 'Hero Shot 2026', '--widths' => ' 800, 400,400, abc, 0, -5,'])
            ->expectsOutputToContain('Registered [hero-shot-2026] in images/site/manifest.json')
            ->assertSuccessful();

        expect((new ImageManifest)->get('hero-shot-2026'))->toBe(['widths' => [400, 800], 'width' => 1000, 'height' => 500, 'fallback' => 800])
            ->and(($this->generatedFiles)())->toBe(['hero-shot-2026-400.webp', 'hero-shot-2026-800.jpg', 'hero-shot-2026-800.webp', 'manifest.json']);
    });

    // Expected: with widths 640, 1280 and 1600 the JPEG fallback is the 1280 version, the largest width not over 1280 pixels.
    it('makes the JPEG fallback at the largest width up to 1280 pixels', function () {
        $source = ($this->makeImage)(2000, 1000, 'png');

        $this->artisan('site:image', ['source' => $source, 'name' => 'hero', '--widths' => '1600,640,1280'])->assertSuccessful();

        expect((new ImageManifest)->get('hero'))->toBe(['widths' => [640, 1280, 1600], 'width' => 2000, 'height' => 1000, 'fallback' => 1280])
            ->and(($this->generatedFiles)())->toBe(['hero-1280.jpg', 'hero-1280.webp', 'hero-1600.webp', 'hero-640.webp', 'manifest.json']);
    });
});

describe('GenerateResponsiveImage::resize (private, via handle)', function () {
    // Expected: a 1200×800 landscape at 640 wide becomes 640×427 (height rounded), for both the WebP and the JPEG.
    it('keeps the proportions of a landscape image when scaling it down', function () {
        $source = ($this->makeImage)(1200, 800);

        $this->artisan('site:image', ['source' => $source, 'name' => 'hero', '--widths' => '640'])->assertSuccessful();

        expect(array_slice(getimagesize("{$this->directory}/hero-640.webp"), 0, 2))->toBe([640, 427])
            ->and(array_slice(getimagesize("{$this->directory}/hero-640.jpg"), 0, 2))->toBe([640, 427]);
    });

    // Expected: a 600×900 portrait gives 300×450 and 600×900 variants; the source size is recorded unchanged.
    it('keeps the proportions of a portrait image at every width', function () {
        $source = ($this->makeImage)(600, 900, 'png');

        $this->artisan('site:image', ['source' => $source, 'name' => 'team', '--widths' => '300,600'])->assertSuccessful();

        expect(array_slice(getimagesize("{$this->directory}/team-300.webp"), 0, 2))->toBe([300, 450])
            ->and(array_slice(getimagesize("{$this->directory}/team-600.webp"), 0, 2))->toBe([600, 900])
            ->and((new ImageManifest)->get('team'))->toMatchArray(['width' => 600, 'height' => 900]);
    });
});

describe('GenerateResponsiveImage::cropToRatio (private, via handle --ratio)', function () {
    // Expected: a 900×1600 portrait cropped to 16:9 becomes 900×506, cut from the middle band (green), not the red top or blue bottom.
    it('crops a tall image to a wide ratio from its vertical centre', function () {
        $source = ($this->makeImage)(900, 1600, 'png', [[220, 20, 20], [20, 200, 20], [20, 20, 220]], horizontal: true);

        $this->artisan('site:image', ['source' => $source, 'name' => 'banner', '--widths' => '900', '--ratio' => '16:9'])->assertSuccessful();

        [$red, $green, $blue] = ($this->pixel)("{$this->directory}/banner-900.webp", 450, 5);
        [$bottomRed, $bottomGreen, $bottomBlue] = ($this->pixel)("{$this->directory}/banner-900.webp", 450, 500);

        expect((new ImageManifest)->get('banner'))->toMatchArray(['width' => 900, 'height' => 506])
            ->and($green)->toBeGreaterThan(150)->and($red)->toBeLessThan(80)->and($blue)->toBeLessThan(80)
            ->and($bottomGreen)->toBeGreaterThan(150)->and($bottomRed)->toBeLessThan(80)->and($bottomBlue)->toBeLessThan(80);
    });

    // Expected: a 300×100 image (red | green | blue stripes) cropped to 1:1 keeps only the centre: 100×100 and green at both edges.
    it('takes a square crop from the horizontal centre of a wide image', function () {
        $source = ($this->makeImage)(300, 100, 'png', [[220, 20, 20], [20, 200, 20], [20, 20, 220]]);

        $this->artisan('site:image', ['source' => $source, 'name' => 'square', '--widths' => '100', '--ratio' => '1:1'])->assertSuccessful();

        [$leftRed, $leftGreen] = ($this->pixel)("{$this->directory}/square-100.webp", 3, 50);
        [$rightRed, $rightGreen, $rightBlue] = ($this->pixel)("{$this->directory}/square-100.webp", 96, 50);

        expect((new ImageManifest)->get('square'))->toMatchArray(['width' => 100, 'height' => 100])
            ->and($leftGreen)->toBeGreaterThan(150)->and($leftRed)->toBeLessThan(80)
            ->and($rightGreen)->toBeGreaterThan(150)->and($rightBlue)->toBeLessThan(80);
    });

    // Expected: a ratio that cannot be used (no number, a zero or a negative side) leaves the 400×300 image uncropped.
    it('ignores a ratio it cannot use', function (string $ratio) {
        $source = ($this->makeImage)(400, 300);

        $this->artisan('site:image', ['source' => $source, 'name' => 'plain', '--widths' => '400', '--ratio' => $ratio])->assertSuccessful();

        expect((new ImageManifest)->get('plain'))->toMatchArray(['width' => 400, 'height' => 300])
            ->and(array_slice(getimagesize("{$this->directory}/plain-400.webp"), 0, 2))->toBe([400, 300]);
    })->with(['wide', '16:0', '0:9', '-4:3', '4']);
});

describe('GenerateResponsiveImage::applyExifOrientation (private, via handle)', function () {
    // Expected: a 400×200 photo tagged "rotate 90° clockwise" (6) becomes a 200×400 portrait with the left (red) half on top;
    // tagged "rotate 90° anticlockwise" (8) the right (blue) half is on top.
    it('turns a sideways camera photo upright', function (int $orientation, string $topColour) {
        $source = ($this->withOrientation)(($this->makeImage)(400, 200, 'jpg', [[220, 20, 20], [20, 20, 220]]), $orientation);

        $this->artisan('site:image', ['source' => $source, 'name' => 'photo', '--widths' => '200'])->assertSuccessful();

        [$red, , $blue] = ($this->pixel)("{$this->directory}/photo-200.webp", 100, 20);

        expect((new ImageManifest)->get('photo'))->toMatchArray(['width' => 200, 'height' => 400])
            ->and($topColour === 'red' ? $red > 150 && $blue < 80 : $blue > 150 && $red < 80)->toBeTrue();
    })->with([
        'orientation 6' => [6, 'red'],
        'orientation 8' => [8, 'blue'],
    ]);

    // Expected: a photo tagged "upside down" (3) keeps its 400×200 size but is turned 180°: blue on the left, red on the right.
    it('turns an upside-down camera photo the right way up', function () {
        $source = ($this->withOrientation)(($this->makeImage)(400, 200, 'jpg', [[220, 20, 20], [20, 20, 220]]), 3);

        $this->artisan('site:image', ['source' => $source, 'name' => 'photo', '--widths' => '400'])->assertSuccessful();

        [$leftRed, , $leftBlue] = ($this->pixel)("{$this->directory}/photo-400.webp", 20, 100);
        [$rightRed, , $rightBlue] = ($this->pixel)("{$this->directory}/photo-400.webp", 380, 100);

        expect((new ImageManifest)->get('photo'))->toMatchArray(['width' => 400, 'height' => 200])
            ->and($leftBlue)->toBeGreaterThan(150)->and($leftRed)->toBeLessThan(80)
            ->and($rightRed)->toBeGreaterThan(150)->and($rightBlue)->toBeLessThan(80);
    });

    // Expected: orientation 1 (already upright) leaves the photo as it is (red left, blue right), and the JPEG fallback carries no EXIF orientation.
    it('leaves an upright photo unchanged and strips its EXIF data', function () {
        $source = ($this->withOrientation)(($this->makeImage)(400, 200, 'jpg', [[220, 20, 20], [20, 20, 220]]), 1);
        expect(@exif_read_data($source)['Orientation'] ?? null)->toBe(1);

        $this->artisan('site:image', ['source' => $source, 'name' => 'photo', '--widths' => '400'])->assertSuccessful();

        [$leftRed, , $leftBlue] = ($this->pixel)("{$this->directory}/photo-400.jpg", 20, 100);

        expect((new ImageManifest)->get('photo'))->toMatchArray(['width' => 400, 'height' => 200])
            ->and($leftRed)->toBeGreaterThan(150)->and($leftBlue)->toBeLessThan(80)
            ->and(@exif_read_data("{$this->directory}/photo-400.jpg")['Orientation'] ?? null)->toBeNull();
    });
});

describe('GenerateResponsiveImage::deletePreviousVariants (private, via handle)', function () {
    // Expected: after a second run with only width 400, the 640 and 1024 files of the first run are gone.
    it('removes the variants left by an earlier run of the same image', function () {
        $source = ($this->makeImage)(1200, 800);
        $this->artisan('site:image', ['source' => $source, 'name' => 'hero', '--widths' => '640,1024'])->assertSuccessful();
        expect(($this->generatedFiles)())->toBe(['hero-1024.jpg', 'hero-1024.webp', 'hero-640.webp', 'manifest.json']);

        $this->artisan('site:image', ['source' => $source, 'name' => 'hero', '--widths' => '400'])->assertSuccessful();

        expect(($this->generatedFiles)())->toBe(['hero-400.jpg', 'hero-400.webp', 'manifest.json']);
    });

    // Expected: only files named exactly "hero-<digits>.webp|jpg" are removed; other images and other file types are kept.
    it('keeps files that belong to other images or are not variants', function () {
        File::ensureDirectoryExists($this->directory);
        foreach (['hero-1600.webp', 'hero-99.jpg', 'hero-dark-640.webp', 'superhero-640.webp', 'hero-640.png', 'hero-notes.txt', 'cta-640.webp'] as $file) {
            File::put("{$this->directory}/{$file}", 'placeholder');
        }

        $this->artisan('site:image', ['source' => ($this->makeImage)(800, 600), 'name' => 'hero', '--widths' => '400'])->assertSuccessful();

        expect(($this->generatedFiles)())->toBe([
            'cta-640.webp', 'hero-400.jpg', 'hero-400.webp', 'hero-640.png', 'hero-dark-640.webp', 'hero-notes.txt', 'manifest.json', 'superhero-640.webp',
        ]);
    });
});
