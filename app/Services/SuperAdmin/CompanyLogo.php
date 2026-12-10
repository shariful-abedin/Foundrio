<?php

namespace App\Services\SuperAdmin;

use App\Models\User;
use App\Services\SystemSettings;
use GdImage;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * The company logo: shown on the public website, the sign-in pages, every
 * panel and the browser tab, and embedded in exported reports.
 *
 * An upload is never stored as sent: it is decoded and re-drawn with GD
 * (at most MAX_SIZE pixels on its longest side), which drops metadata and
 * anything that is not image data. A PNG copy keeps transparency for the
 * pages; a JPEG copy on white is embedded in PDF reports. Both live on the
 * private `local` disk. Only the re-drawn PNG is ever served, publicly, by
 * App\Http\Controllers\BrandingLogoController, since a website logo is
 * public by nature; the upload itself never leaves the server.
 */
class CompanyLogo
{
    public const MAX_SIZE = 512;

    private const PNG = 'branding/company-logo.png';

    private const JPEG = 'branding/company-logo.jpg';

    public function __construct(private SystemSettings $settings) {}

    public function exists(): bool
    {
        try {
            $version = $this->settings->get('company.logo');
        } catch (QueryException) {
            // Every page shows the logo, the public website included; if the
            // settings cannot be read, it falls back to the built-in mark
            // instead of failing the page.
            return false;
        }

        return $version !== null && Storage::disk('local')->exists(self::PNG);
    }

    /**
     * A cache-busting version, changed whenever a new logo is stored.
     */
    public function version(): ?string
    {
        return $this->exists() ? (string) $this->settings->get('company.logo') : null;
    }

    /**
     * The public address of the logo, with its version so a new upload is
     * fetched straight away; null while no logo is uploaded.
     */
    public function publicUrl(): ?string
    {
        $version = $this->version();

        return $version === null ? null : route('branding.logo', ['v' => $version]);
    }

    public function pngPath(): ?string
    {
        return $this->exists() ? Storage::disk('local')->path(self::PNG) : null;
    }

    public function jpegPath(): ?string
    {
        return $this->exists() && Storage::disk('local')->exists(self::JPEG) ? Storage::disk('local')->path(self::JPEG) : null;
    }

    /**
     * @throws ValidationException when the file cannot be decoded as an image
     */
    public function store(UploadedFile $file, User $actor): void
    {
        $source = @imagecreatefromstring((string) $file->get());

        if (! $source instanceof GdImage) {
            throw ValidationException::withMessages(['logo' => __('The logo could not be read as an image.')]);
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_SIZE / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $png = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($png, false);
        imagesavealpha($png, true);
        imagefill($png, 0, 0, (int) imagecolorallocatealpha($png, 255, 255, 255, 127));
        imagecopyresampled($png, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        $jpeg = imagecreatetruecolor($targetWidth, $targetHeight);
        imagefill($jpeg, 0, 0, (int) imagecolorallocate($jpeg, 255, 255, 255));
        imagecopyresampled($jpeg, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        Storage::disk('local')->put(self::PNG, $this->encode(fn () => imagepng($png, null, 9)));
        Storage::disk('local')->put(self::JPEG, $this->encode(fn () => imagejpeg($jpeg, null, 90)));

        $this->settings->put(['company.logo' => now()->format('YmdHis')], $actor);
    }

    public function remove(User $actor): void
    {
        Storage::disk('local')->delete([self::PNG, self::JPEG]);

        $this->settings->put(['company.logo' => null], $actor);
    }

    private function encode(callable $writer): string
    {
        ob_start();
        $writer();

        return (string) ob_get_clean();
    }
}
