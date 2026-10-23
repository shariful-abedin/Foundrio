<?php

it('renders the published address, phone, email addresses, map and facebook page', function () {
    useFoundrioFixture();

    $response = $this->get(route('contact'));

    $response->assertOk();
    $response->assertSeeTextInOrder(['House-21, Road-17, Banani C/A, Dhaka-1213', 'Open in Google Maps', '01813366009', 'info@foundrio-bd.com', 'foundriodesign@foundrio-bd.com', 'Facebook']);
    $response->assertSee('href="https://maps.app.goo.gl/4uxqcrkVVrSUff5f6"', escape: false);
    $response->assertSee('href="tel:+8801813366009"', escape: false);
    $response->assertSee('href="https://www.facebook.com/foundrio.bd"', escape: false);
    $response->assertSee('href="mailto:info@foundrio-bd.com?subject=New%20project%20enquiry"', escape: false);
});

it('links the start a project button to the project inquiry form', function () {
    $content = $this->get(route('contact'))->getContent();

    // Case-sensitive, so the header's "Start a Project" buttons do not count.
    expect($content)->toMatch('/<a href="'.preg_quote(route('project-inquiry.create'), '/').'"[^>]*>\s*<span>Start a project<\/span>/');
});

it('shows the plus code and office hours when they are configured', function () {
    useFoundrioFixture();
    config(['site.office' => ['plus_code' => 'QCV3+8Q Dhaka', 'hours' => 'Saturday – Thursday, 10:00 – 19:00']]);

    $response = $this->get(route('contact'));

    $response->assertSeeText('Plus code QCV3+8Q Dhaka');
    $response->assertSeeTextInOrder(['Hours', 'Saturday – Thursday, 10:00 – 19:00']);
});

it('hides the plus code and office hours when they are not configured', function () {
    useFoundrioFixture();
    config(['site.office' => ['plus_code' => null, 'hours' => null]]);

    $response = $this->get(route('contact'));

    $response->assertDontSeeText('Plus code');
    $response->assertDontSeeText('Hours');
});
