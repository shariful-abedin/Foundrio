<?php

use App\Support\ImageManifest;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->manifestBackup = File::exists(ImageManifest::path()) ? File::get(ImageManifest::path()) : null;
    $this->directory = public_path(ImageManifest::DIRECTORY);
});

afterEach(function () {
    foreach (File::glob($this->directory.'/pest-fixture-*') as $file) {
        File::delete($file);
    }

    if ($this->manifestBackup !== null) {
        File::put(ImageManifest::path(), $this->manifestBackup);
    }
});

function makeFixtureImage(int $width, int $height): string
{
    $path = tempnam(sys_get_temp_dir(), 'img').'.jpg';
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, imagecolorallocate($image, 120, 110, 100));
    imagejpeg($image, $path);

    return $path;
}

it('generates webp variants that never upscale plus a jpeg fallback and registers them', function () {
    $source = makeFixtureImage(1200, 800);

    $this->artisan('site:image', ['source' => $source, 'name' => 'pest-fixture-hero', '--widths' => '640,1024,1600'])
        ->assertSuccessful();

    expect(File::exists("{$this->directory}/pest-fixture-hero-640.webp"))->toBeTrue()
        ->and(File::exists("{$this->directory}/pest-fixture-hero-1024.webp"))->toBeTrue()
        ->and(File::exists("{$this->directory}/pest-fixture-hero-1600.webp"))->toBeFalse()
        ->and(File::exists("{$this->directory}/pest-fixture-hero-1024.jpg"))->toBeTrue();

    $entry = (new ImageManifest)->get('pest-fixture-hero');

    expect($entry)->toBe(['widths' => [640, 1024], 'width' => 1200, 'height' => 800, 'fallback' => 1024]);
});

it('centre-crops the image to the requested ratio', function () {
    $source = makeFixtureImage(1200, 800);

    $this->artisan('site:image', ['source' => $source, 'name' => 'pest-fixture-square', '--widths' => '400', '--ratio' => '1:1'])
        ->assertSuccessful();

    [$width, $height] = getimagesize("{$this->directory}/pest-fixture-square-400.webp");

    expect([$width, $height])->toBe([400, 400]);
});

it('rejects a source that is not an image', function () {
    $source = tempnam(sys_get_temp_dir(), 'txt');
    file_put_contents($source, '<?php echo "not an image";');

    $this->artisan('site:image', ['source' => $source, 'name' => 'pest-fixture-bad'])
        ->assertFailed();

    expect(File::glob($this->directory.'/pest-fixture-bad-*'))->toBeEmpty();
});
