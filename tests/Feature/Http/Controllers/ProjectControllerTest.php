<?php

describe('index', function () {
    it('lists every completed project with a count for each category filter', function () {
        useFoundrioFixture();

        $response = $this->get(route('projects.index'));

        $response->assertOk();
        $response->assertSeeTextInOrder(['Fortress Winterfall', 'Football Field – Uttara', 'Masud Residence', 'Nijhum Polli Resort', 'Enamul Residence']);
        $response->assertSeeTextInOrder(['All', '5', 'Commercial', '3', 'Interior', '1', 'Residential', '3']);
        $response->assertSee('href="'.route('projects.show', 'fortress-winterfall').'"', escape: false);
    });

    it('shows only the projects in the requested category', function () {
        useFoundrioFixture();

        $response = $this->get(route('projects.index', ['category' => 'interior']));

        $response->assertOk();
        $response->assertSeeText('Interior projects (1)');
        $response->assertSeeText('Nijhum Polli Resort');
        $response->assertDontSeeText('Fortress Winterfall');
        expect($response->getContent())->toMatch('/href="'.preg_quote(route('projects.index', ['category' => 'interior']).'#completed', '/').'"\s+aria-current="true"/');
    });

    it('shows every project when the requested category does not exist', function () {
        useFoundrioFixture();

        $response = $this->get(route('projects.index', ['category' => 'hospitality']));

        $response->assertOk();
        $response->assertSeeText('All projects (5)');
    });

    it('does not offer a category filter for categories without completed projects', function () {
        useFoundrioFixture();

        $response = $this->get(route('projects.index'));

        $response->assertDontSee('category=religious', escape: false);
        $response->assertDontSee('category=mixeduse', escape: false);
    });

    it('omits the year and location of a project card when the website does not publish them', function () {
        useFoundrioFixture();

        $response = $this->get(route('projects.index', ['category' => 'residential']));

        $response->assertSeeTextInOrder(['Fortress Winterfall', 'Bashundhara R/A.', '2025', 'Masud Residence', 'Agargaon', 'Enamul Residence']);
        expect($response->getContent())->toMatch('/Enamul Residence<\/h3>\s*<span class="mt-5 block h-px w-12/');
    });

    it('shows the empty state when no upcoming projects have been announced', function () {
        useFoundrioFixture([]);

        $response = $this->get(route('projects.index'));

        $response->assertOk();
        $response->assertSee('id="upcoming"', escape: false);
        $response->assertSeeText(config('pages.projects.upcoming.empty'));
        $response->assertDontSee('Filter upcoming projects by location');
    });

    it('lists upcoming projects with their location, details and map link', function () {
        useFoundrioFixture([
            [
                'title' => 'Aftabnagar Tower',
                'category' => 'residential',
                'description' => 'A ten-storey residential building.',
                'expectedStart' => '2027',
                'location' => ['name' => 'Aftabnagar', 'address' => 'Block C, Aftabnagar', 'lat' => 23.7671, 'lng' => 90.4473],
            ],
        ]);

        $response = $this->get(route('projects.index'));

        $response->assertOk();
        $response->assertDontSeeText(config('pages.projects.upcoming.empty'));
        $response->assertSeeTextInOrder(['Aftabnagar', 'Block C, Aftabnagar', 'Aftabnagar Tower', 'Residential · Expected start: 2027', 'A ten-storey residential building.', 'View on map']);
        $response->assertSee('href="https://www.google.com/maps/search/?api=1&amp;query=23.7671%2C90.4473"', escape: false);
    });

    it('shows only the upcoming projects at the requested location', function () {
        useFoundrioFixture([
            ['title' => 'Aftabnagar Tower', 'location' => ['name' => 'Aftabnagar']],
            ['title' => 'Uttara Plaza', 'location' => ['name' => 'Uttara']],
        ]);

        $response = $this->get(route('projects.index', ['location' => 'uttara']));

        $response->assertOk();
        $response->assertSeeText('Uttara Plaza');
        $response->assertDontSeeText('Aftabnagar Tower');
        $response->assertSeeTextInOrder(['All locations', '2', 'Aftabnagar', '1', 'Uttara', '1']);
    });

    it('keeps the category filter when filtering upcoming projects by location', function () {
        useFoundrioFixture([
            ['title' => 'Uttara Plaza', 'location' => ['name' => 'Uttara']],
        ]);

        $response = $this->get(route('projects.index', ['category' => 'commercial']));

        $response->assertSee('href="'.e(route('projects.index', ['category' => 'commercial', 'location' => 'uttara'])).'#upcoming"', escape: false);
    });

    it('escapes hand-entered upcoming project content', function () {
        useFoundrioFixture([
            ['title' => '<script>alert("title")</script>', 'description' => '<img src=x onerror=alert(1)>', 'location' => ['name' => '<b>Gulshan</b>']],
        ]);

        $response = $this->get(route('projects.index'));

        $response->assertSee('&lt;script&gt;alert(&quot;title&quot;)&lt;/script&gt;', escape: false);
        $response->assertDontSee('<script>alert("title")</script>', escape: false);
        $response->assertDontSee('<img src=x onerror=alert(1)>', escape: false);
        $response->assertDontSee('<b>Gulshan</b>', escape: false);
    });
});

describe('show', function () {
    it('renders the published details and gallery of a project', function () {
        useFoundrioFixture();

        $response = $this->get(route('projects.show', 'fortress-winterfall'));

        $response->assertOk();
        $response->assertSee('<title>Fortress Winterfall — '.e(config('pages.projects.meta.title')).'</title>', escape: false);
        $response->assertSeeTextInOrder(['Residential', 'Fortress Winterfall', 'Project Location', 'Bashundhara R/A.', 'Project Story', 'G+9 Story', 'Site Area', '5 Katha']);
        $response->assertSee('srcset="'.asset('images/foundrio/2026/02/fortress-1024x683.png').' 1024w, '.asset('images/foundrio/2026/02/fortress-1536x1024.png').' 1536w"', escape: false);
        $response->assertSee('alt="Fortress Winterfall — image 2 of 2"', escape: false);
    });

    it('says the details are unpublished and omits the gallery for a project without them', function () {
        useFoundrioFixture();

        $response = $this->get(route('projects.show', 'enamul-residence'));

        $response->assertOk();
        $response->assertSeeText('Details for this project have not been published yet.');
        $response->assertDontSee('id="gallery-title"', escape: false);
    });

    it('renders the published description of a project', function () {
        useFoundrioFixture();

        $response = $this->get(route('projects.show', 'masud-residence'));

        $response->assertSeeText('A nine-storey building with shops below and apartments above.');
    });

    it('links to the neighbouring projects in portfolio order', function () {
        useFoundrioFixture();

        $response = $this->get(route('projects.show', 'masud-residence'));

        $response->assertSeeTextInOrder(['Previous project', 'Football Field – Uttara', 'Next project', 'Nijhum Polli Resort']);
    });

    it('marks Projects as the current page in the navigation', function () {
        useFoundrioFixture();

        $response = $this->get(route('projects.show', 'fortress-winterfall'));

        expect($response->getContent())->toMatch('/data-nav-link="projects"\s+aria-current="page"/');
    });

    it('escapes scraped project content', function () {
        useFoundrioFixture(modifyDataset: function (array $dataset): array {
            $dataset['completedProjects'][0]['title'] = '<script>alert("xss")</script>';
            $dataset['completedProjects'][0]['facts'][0]['value'] = '<img src=x onerror=alert(1)>';

            return $dataset;
        });

        $response = $this->get(route('projects.show', 'fortress-winterfall'));

        $response->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', escape: false);
        $response->assertDontSee('<script>alert("xss")</script>', escape: false);
        $response->assertDontSee('<img src=x onerror=alert(1)>', escape: false);
    });

    it('returns 404 for a project that does not exist', function (string $slug) {
        useFoundrioFixture();

        $this->get('/projects/'.$slug)->assertNotFound();
    })->with([
        'unknown slug' => 'riverside-residences',
        'slug outside the allowed characters' => 'Fortress_Winterfall',
    ]);
});
