<?php

it('renders every homepage section', function () {
    $response = $this->get(route('home'));

    $response->assertOk();

    foreach (['top', 'about', 'services', 'projects', 'expertise', 'process', 'why-us', 'careers', 'contact'] as $sectionId) {
        $response->assertSee('id="'.$sectionId.'"', escape: false);
    }

    $response->assertSeeText(['Building', 'what lasts.', 'Selected projects', 'Our process', 'Have a project']);
});

it('renders the primary navigation with every section link and the project call to action', function () {
    $response = $this->get(route('home'));

    foreach (config('site.navigation') as $item) {
        $response->assertSee('data-nav-link="'.$item['anchor'].'"', escape: false);
        $response->assertSeeText($item['label']);
    }

    $response->assertSeeText('Start a Project');
    $response->assertSee('aria-controls="mobile-menu"', escape: false);
});

it('renders search and social metadata', function () {
    $response = $this->get(route('home'));

    $response->assertSee('<title>'.e(config('homepage.meta.title')).'</title>', escape: false);
    $response->assertSee('<meta name="description" content="'.e(config('homepage.meta.description')).'">', escape: false);
    $response->assertSee('<link rel="canonical" href="'.route('home').'">', escape: false);
    $response->assertSee('property="og:title"', escape: false);
    $response->assertSee('property="og:image" content="'.asset('images/site/og-default-1200.jpg').'"', escape: false);
    $response->assertSee('<script type="application/ld+json"', escape: false);
    $response->assertSee('{"@context":"https://schema.org","@type":"Organization","name":"'.config('site.name').'"', escape: false);
    $response->assertDontSee('$__contextArgs', escape: false);
});

it('serves responsive webp images with a jpeg fallback and preloads the first hero image', function () {
    $response = $this->get(route('home'));

    $response->assertSee('<link rel="preload" as="image" type="image/webp"', escape: false);
    $response->assertSee(asset('images/site/hero-architecture-640.webp').' 640w', escape: false);
    $response->assertSee('src="'.asset('images/site/hero-architecture-1024.jpg').'"', escape: false);
    $response->assertSee('data-srcset="'.asset('images/site/hero-construction-640.webp'), escape: false);
});

it('discloses placeholder statistics and sample projects while they are flagged as placeholders', function () {
    config(['homepage.stats.placeholder' => true, 'homepage.projects.placeholder' => true]);

    $this->get(route('home'))
        ->assertSeeText(config('homepage.stats.note'))
        ->assertSeeText(config('homepage.projects.note'));

    config(['homepage.stats.placeholder' => false, 'homepage.projects.placeholder' => false]);

    $this->get(route('home'))
        ->assertDontSeeText(config('homepage.stats.note'))
        ->assertDontSeeText(config('homepage.projects.note'));
});

it('renders the statistics, services and first four projects published on foundrio-bd.com', function () {
    useFoundrioFixture();

    $response = $this->get(route('home'));

    $response->assertOk();
    $response->assertSee('data-counter="10"', escape: false);
    $response->assertSeeTextInOrder(['Years of experience', 'Design projects completed']);
    $response->assertSeeTextInOrder(['Design', 'Architecture & Structural Design', 'Designs that blend creativity and engineering precision.', 'Development', 'Land Development', 'Engineering', 'Traffic Impact Assessment (TIA)']);
    $response->assertSeeText(['Fortress Winterfall', 'Football Field – Uttara', 'Masud Residence', 'Nijhum Polli Resort']);
    $response->assertDontSeeText('Enamul Residence');
    $response->assertSee('href="'.route('projects.index').'"', escape: false);
});

it('renders the company contact details from foundrio-bd.com and no placeholder contacts', function () {
    useFoundrioFixture();

    $response = $this->get(route('home'));

    $response->assertSeeText(['House-21, Road-17, Banani C/A, Dhaka-1213', '01813366009', 'info@foundrio-bd.com', 'foundriodesign@foundrio-bd.com']);
    $response->assertSeeText(now()->year.' Foundrio Design & Consultant. All rights reserved.');
    $response->assertSee('href="mailto:info@foundrio-bd.com?subject=Career%20enquiry"', escape: false);
    $response->assertSee('href="https://www.facebook.com/foundrio.bd"', escape: false);
    $response->assertSee('"telephone":"+8801813366009"', escape: false);
    $response->assertDontSee('foundrio.example', escape: false);
    $response->assertDontSeeText('coming soon');
});

it('links the navigation to the projects, team and contact pages', function () {
    useFoundrioFixture();

    $response = $this->get(route('home'));

    foreach (['projects' => route('projects.index'), 'team' => route('team'), 'contact' => route('contact')] as $anchor => $url) {
        expect($response->getContent())->toMatch('/href="'.preg_quote($url, '/').'" class="nav-link" data-nav-link="'.$anchor.'"/');
    }
});

it('links every start a project button to the project inquiry form', function () {
    $content = $this->get(route('home'))->getContent();

    preg_match_all('/<a href="([^"]*)"[^>]*>\s*<span>Start a project<\/span>/i', $content, $matches);

    // The header and mobile menu buttons, the hero and the closing call to action.
    expect($matches[1])->toBe(array_fill(0, 4, route('project-inquiry.create')));
});

it('escapes content so markup in editable copy cannot inject scripts', function () {
    config(['homepage.hero.lead' => '<script>alert("xss")</script>']);

    $this->get(route('home'))
        ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', escape: false)
        ->assertDontSee('<script>alert("xss")</script>', escape: false);
});

it('sends security headers with a nonce-based content security policy', function () {
    $response = $this->get(route('home'));

    $policy = $response->headers->get('Content-Security-Policy');

    expect($policy)
        ->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'none'")
        ->toContain("object-src 'none'")
        ->toMatch("/script-src 'self' 'nonce-[A-Za-z0-9]+'/")
        ->not->toContain('unsafe-eval');

    preg_match("/'nonce-([A-Za-z0-9]+)'/", $policy, $matches);
    $response->assertSee('<script nonce="'.$matches[1].'">', escape: false);

    $response->assertHeader('X-Content-Type-Options', 'nosniff');
    $response->assertHeader('X-Frame-Options', 'DENY');
    $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    $response->assertHeader('Permissions-Policy');
});
