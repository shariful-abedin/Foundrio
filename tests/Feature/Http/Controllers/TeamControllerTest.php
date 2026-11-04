<?php

use Illuminate\Support\Str;

it('lists every team member with their role and photo', function () {
    useFoundrioFixture();

    $response = $this->get(route('team'));

    $response->assertOk();
    $response->assertSeeTextInOrder(['Engr. Arafat Rahman', 'Founder & Managing Director', 'Arch. Md. Ali Aslam', 'Principal Architect']);
    $response->assertSee('src="'.asset('images/foundrio/2026/01/arafat.jpeg').'"', escape: false);
});

it('offers the office inbox for team members without published contact details', function () {
    useFoundrioFixture();

    $response = $this->get(route('team'));

    $response->assertSee('href="mailto:info@foundrio-bd.com?subject=Attention%3A%20Engr.%20Arafat%20Rahman"', escape: false);
    $response->assertSeeText(config('pages.team.contact_note'));
});

it('shows the office address, phone number and every email address from the company data file', function () {
    useFoundrioFixture(modifyDataset: function (array $dataset): array {
        $dataset['company']['address'] = 'House-99, Road-1, Gulshan, Dhaka';
        $dataset['company']['emails'] = ['office@foundrio-bd.com', 'projects@foundrio-bd.com'];

        return $dataset;
    });

    $response = $this->get(route('team'));

    // The footer repeats these on every page, so look only at the page's own content.
    $pageContent = Str::between($response->getContent(), '<main', '</main>');
    expect($pageContent)->toContain(
        'House-99, Road-1, Gulshan, Dhaka',
        'href="tel:+8801813366009"',
        'href="mailto:office@foundrio-bd.com"',
        'href="mailto:projects@foundrio-bd.com"',
    );
});

it('shows published personal contact details instead of the office fallback', function () {
    useFoundrioFixture(modifyDataset: function (array $dataset): array {
        $dataset['teamMembers'] = [[...$dataset['teamMembers'][0], 'email' => 'arafat@foundrio-bd.com', 'phone' => '+8801700000000']];

        return $dataset;
    });

    $response = $this->get(route('team'));

    $response->assertSee('href="mailto:arafat@foundrio-bd.com"', escape: false);
    $response->assertSee('href="tel:+8801700000000"', escape: false);
    $response->assertDontSee('subject=Attention', escape: false);
});

it('marks Team as the current page in the navigation', function () {
    useFoundrioFixture();

    $response = $this->get(route('team'));

    expect($response->getContent())->toMatch('/data-nav-link="team"\s+aria-current="page"/');
});

it('escapes scraped team member names and roles', function () {
    useFoundrioFixture(modifyDataset: function (array $dataset): array {
        $dataset['teamMembers'][0]['name'] = '<script>alert("name")</script>';
        $dataset['teamMembers'][0]['role'] = '<img src=x onerror=alert(1)>';

        return $dataset;
    });

    $response = $this->get(route('team'));

    $response->assertSee('&lt;script&gt;alert(&quot;name&quot;)&lt;/script&gt;', escape: false);
    $response->assertDontSee('<script>alert("name")</script>', escape: false);
    $response->assertDontSee('<img src=x onerror=alert(1)>', escape: false);
});
