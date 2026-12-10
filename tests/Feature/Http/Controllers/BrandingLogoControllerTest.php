<?php

/*
 * Tests for App\Http\Controllers\BrandingLogoController and the logo
 * components: the logo the Super Admin uploads shows on every page.
 *
 * Run: php artisan test tests/Feature/Http/Controllers/BrandingLogoControllerTest.php
 */

use App\Models\User;
use App\Services\SuperAdmin\CompanyLogo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

/**
 * Upload a logo the way the Settings page does, and return its public address.
 */
function uploadCompanyLogo(): string
{
    $logo = app(CompanyLogo::class);
    $logo->store(UploadedFile::fake()->image('logo.png', 64, 64), User::factory()->superAdmin()->create());

    return (string) $logo->publicUrl();
}

describe('BrandingLogoController', function () {
    // Expected: anyone, signed in or not, gets the re-drawn PNG, cacheable for good at its versioned address.
    it('serves the uploaded logo to visitors', function () {
        $url = uploadCompanyLogo();

        $this->get($url)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cache-Control', 'immutable, max-age=31536000, public');
    });

    // Expected: an old or missing version is only cached briefly.
    it('caches an address with an old version only briefly', function () {
        uploadCompanyLogo();

        $this->get(route('branding.logo', ['v' => 'old']))
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=300, public');
    });

    // Expected: 404 while no logo is uploaded.
    it('answers 404 when no logo is uploaded', function () {
        $this->get(route('branding.logo'))->assertNotFound();
    });
});

describe('the uploaded logo on every page', function () {
    // Expected: the website, the sign-in page and both staff panels show the uploaded logo and use it as the tab icon.
    it('shows the uploaded logo everywhere, not only in the Super Admin panel', function (Closure $visit) {
        $url = uploadCompanyLogo();

        $visit($this)
            ->assertOk()
            ->assertSee('src="'.e($url).'"', false)
            ->assertSee('<link rel="icon" href="'.e($url).'" type="image/png">', false)
            ->assertDontSee('favicon.svg', false);
    })->with([
        'public website' => [fn ($test) => $test->get(route('home'))],
        'sign-in page' => [fn ($test) => $test->get(route('admin.login'))],
        'admin panel' => [fn ($test) => $test->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))],
        'employee panel' => [fn ($test) => $test->actingAs(User::factory()->managedBy(null)->create())->get(route('employee.dashboard'))],
    ]);

    // Expected: the Super Admin panel's tab icon follows the uploaded logo too.
    it('uses the uploaded logo as the Super Admin panel tab icon', function () {
        $url = uploadCompanyLogo();

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertSee('<link rel="icon" href="'.e($url).'" type="image/png">', false);
    });

    // Expected: without an upload, the built-in mark and favicon stay.
    it('keeps the built-in mark and favicon while no logo is uploaded', function () {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('favicon.svg', false)
            ->assertDontSee(route('branding.logo'), false);
    });

    // Expected: removing the logo brings the built-in mark back everywhere.
    it('goes back to the built-in mark when the logo is removed', function () {
        uploadCompanyLogo();
        app(CompanyLogo::class)->remove(User::factory()->superAdmin()->create());

        $this->get(route('home'))->assertSee('favicon.svg', false)->assertDontSee(route('branding.logo'), false);
    });
});
