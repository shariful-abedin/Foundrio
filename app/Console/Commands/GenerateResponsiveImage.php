<?php

namespace App\Console\Commands;

use App\Support\ImageManifest;
use GdImage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * Turns an original photograph into optimised responsive variants for the
 * public website. Re-encoding through GD also strips EXIF/GPS metadata.
 *
 * Example: php artisan site:image ~/photos/tower.jpg hero-architecture
 */
#[Signature('site:image
    {source : Path to the original photograph (JPEG, PNG or WebP)}
    {name : Base name for the generated files, e.g. hero-architecture}
    {--widths=640,1024,1600,2400 : Comma separated output widths in pixels}
    {--ratio= : Optional centre crop such as 16:9 or 4:5}
    {--quality=78 : Encoding quality between 40 and 95}')]
#[Description('Create optimised responsive WebP variants and a JPEG fallback of a website image')]
class GenerateResponsiveImage extends Command
{
    /**
     * Width of the JPEG fallback served to browsers without WebP support.
     */
    private const FALLBACK_WIDTH = 1280;

    public function handle(ImageManifest $manifest): int
    {
        $source = (string) $this->argument('source');
        $name = Str::slug((string) $this->argument('name'));
        $quality = max(40, min(95, (int) $this->option('quality')));

        if (! is_file($source) || ($info = @getimagesize($source)) === false) {
            $this->components->error("[{$source}] is not a readable image.");

            return self::FAILURE;
        }

        if (! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            $this->components->error('Only JPEG, PNG and WebP sources are supported.');

            return self::FAILURE;
        }

        $image = imagecreatefromstring((string) file_get_contents($source));

        if ($image === false) {
            $this->components->error('The image could not be decoded.');

            return self::FAILURE;
        }

        $image = $this->applyExifOrientation($image, $source, $info[2]);

        if ($ratio = $this->option('ratio')) {
            $image = $this->cropToRatio($image, (string) $ratio);
        }

        $sourceWidth = imagesx($image);
        $sourceHeight = imagesy($image);

        $widths = collect(explode(',', (string) $this->option('widths')))
            ->map(fn (string $width): int => (int) trim($width))
            ->filter(fn (int $width): bool => $width > 0 && $width <= $sourceWidth)
            ->unique()
            ->sort()
            ->values();

        if ($widths->isEmpty()) {
            $widths = collect([$sourceWidth]);
        }

        $directory = public_path(ImageManifest::DIRECTORY);
        File::ensureDirectoryExists($directory);
        $this->deletePreviousVariants($directory, $name);

        $rows = [];

        foreach ($widths as $width) {
            $resized = $this->resize($image, $width);
            $path = "{$directory}/{$name}-{$width}.webp";
            imagewebp($resized, $path, $quality);
            $rows[] = [basename($path), imagesx($resized).'×'.imagesy($resized), Number::fileSize((int) filesize($path), 1)];
        }

        $fallbackWidth = $widths->filter(fn (int $width): bool => $width <= self::FALLBACK_WIDTH)->last() ?? $widths->first();
        $fallback = $this->resize($image, $fallbackWidth);
        imageinterlace($fallback, true);
        $fallbackPath = "{$directory}/{$name}-{$fallbackWidth}.jpg";
        imagejpeg($fallback, $fallbackPath, $quality);
        $rows[] = [basename($fallbackPath), imagesx($fallback).'×'.imagesy($fallback), Number::fileSize((int) filesize($fallbackPath), 1)];

        $manifest->put($name, [
            'widths' => $widths->all(),
            'width' => $sourceWidth,
            'height' => $sourceHeight,
            'fallback' => $fallbackWidth,
        ]);

        $this->table(['File', 'Dimensions', 'Size'], $rows);
        $this->components->info("Registered [{$name}] in ".ImageManifest::DIRECTORY.'/manifest.json');

        return self::SUCCESS;
    }

    private function resize(GdImage $image, int $width): GdImage
    {
        $height = (int) round(imagesy($image) * ($width / imagesx($image)));

        $resized = imagecreatetruecolor($width, $height);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        return $resized;
    }

    private function cropToRatio(GdImage $image, string $ratio): GdImage
    {
        [$ratioWidth, $ratioHeight] = array_map('floatval', explode(':', $ratio) + [1 => 0]);

        if ($ratioWidth <= 0 || $ratioHeight <= 0) {
            return $image;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $target = $ratioWidth / $ratioHeight;

        if ($width / $height > $target) {
            $cropWidth = (int) round($height * $target);
            $rectangle = ['x' => intdiv($width - $cropWidth, 2), 'y' => 0, 'width' => $cropWidth, 'height' => $height];
        } else {
            $cropHeight = (int) round($width / $target);
            $rectangle = ['x' => 0, 'y' => intdiv($height - $cropHeight, 2), 'width' => $width, 'height' => $cropHeight];
        }

        return imagecrop($image, $rectangle) ?: $image;
    }

    private function applyExifOrientation(GdImage $image, string $source, int $type): GdImage
    {
        if ($type !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($source)['Orientation'] ?? 1);

        return match ($orientation) {
            3 => imagerotate($image, 180, 0) ?: $image,
            6 => imagerotate($image, -90, 0) ?: $image,
            8 => imagerotate($image, 90, 0) ?: $image,
            default => $image,
        };
    }

    private function deletePreviousVariants(string $directory, string $name): void
    {
        foreach (File::files($directory) as $file) {
            if (preg_match('/^'.preg_quote($name, '/').'-\d+\.(webp|jpg)$/', $file->getFilename())) {
                File::delete($file->getPathname());
            }
        }
    }
}
