<?php

/*
 * Tests for App\View\Components\Site\Seo: the search-engine and social-media tags
 * on public pages (canonical link, preview image and organisation details).
 *
 * Run: php artisan test tests/Feature/View/Components/Site/SeoTest.php
 */

use App\Support\FoundrioData;
use App\Support\ImageManifest;
use App\View\Components\Site\Seo;
use Illuminate\Http\Request;

/**
 * An image manifest that knows the default social preview image.
 */
function manifestWithPreviewImage(): ImageManifest
{
    return new class extends ImageManifest
    {
        public function all(): array
        {
            return [config('site.og_image') => ['widths' => [1200], 'fallback' => 1200, 'width' => 1200, 'height' => 630]];
        }
    };
}

/**
 * The SEO component for a page, using the test copy of the company data.
 */
function seoFor(FoundrioData $data, ?string $canonical = null, ?string $image = null): Seo
{
    return new Seo(manifestWithPreviewImage(), $data, title: 'Projects', description: 'Our work.', canonical: $canonical, image: $image);
}

describe('Seo::__construct', function () {
    // Expected: without arguments the canonical link is the current address and the image is the default preview JPEG.
    it('falls back to the current address and the default preview image', function () {
        // Pretend the visitor is on /projects.
        $this->app->instance('request', Request::create(url('/projects')));

        $seo = seoFor(useFoundrioFixture());

        expect($seo->canonical)->toBe(url('/projects'))
            ->and($seo->image)->toBe(asset('images/site/'.config('site.og_image').'-1200.jpg'));
    });

    // Expected: a canonical link and image given by the page are used as they are.
    it('keeps a canonical link and image chosen by the page', function () {
        $seo = seoFor(useFoundrioFixture(), canonical: 'https://foundrio-bd.com/projects/banani', image: 'https://foundrio-bd.com/banani.jpg');

        expect($seo->canonical)->toBe('https://foundrio-bd.com/projects/banani')
            ->and($seo->image)->toBe('https://foundrio-bd.com/banani.jpg');
    });
});

describe('Seo::structuredData', function () {
    // Expected: Organization JSON with the legal name, phone, first email, a Dhaka address and the Facebook page.
    it('describes the company for search engines', function () {
        $data = json_decode(seoFor(useFoundrioFixture())->structuredData(), true);

        expect($data)->toMatchArray([
            '@type' => 'Organization',
            'legalName' => 'Foundrio Design & Consultant',
            'telephone' => '+8801813366009',
            'email' => 'info@foundrio-bd.com',
            'sameAs' => ['https://www.facebook.com/foundrio.bd'],
        ])->and($data['address'])->toMatchArray(['addressLocality' => 'Dhaka', 'addressCountry' => 'BD']);
    });

    // Expected: a company name containing "</script>" appears in the output only in escaped form (the raw
    // tag is absent, yet decoding gives the name back), and a missing Facebook page leaves "sameAs" out.
    it('cannot break out of its script tag and leaves out missing details', function () {
        $name = 'Foundrio</script><script>alert(1)</script>';
        $data = useFoundrioFixture(modifyDataset: function (array $dataset) use ($name): array {
            $dataset['company']['name'] = $name;
            $dataset['company']['facebookUrl'] = null;

            return $dataset;
        });

        $json = seoFor($data)->structuredData();

        expect($json)->not->toContain('<')
            ->and(json_decode($json, true)['legalName'])->toBe($name)
            ->and(json_decode($json, true))->not->toHaveKey('sameAs');
    });
});
