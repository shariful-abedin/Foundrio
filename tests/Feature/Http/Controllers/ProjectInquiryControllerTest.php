<?php

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // The start date may not be in the past, so "today" must not drift.
    $this->travelTo('2026-11-02 10:00:00');
});

/**
 * A complete, valid "Start a project" submission.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function projectInquiryPayload(array $overrides = []): array
{
    return [
        'name' => 'Ayesha Rahman',
        'email' => 'ayesha@example.com',
        'phone' => '+880 1712-345678',
        'company' => 'Rahman Holdings',
        'project_type' => 'residential',
        'subject' => 'Six-storey family residence',
        'message' => 'A six-storey residence on a five katha plot in Bashundhara.',
        'budget' => '1_to_5_crore',
        'expected_start_date' => '2026-12-01',
        'preferred_contact_method' => 'phone',
        ...$overrides,
    ];
}

it('renders the project inquiry form with a CSRF token, every field and the project types', function () {
    $response = $this->get(route('project-inquiry.create'));

    $response->assertOk();
    $response->assertSeeText(['Tell us about', 'your project.']);
    $response->assertSee('action="'.route('project-inquiry.store').'"', escape: false);
    $response->assertSee('name="_token"', escape: false);

    foreach (['name', 'email', 'phone', 'company', 'project_type', 'subject', 'message', 'budget', 'expected_start_date', 'preferred_contact_method'] as $field) {
        $response->assertSee('name="'.$field.'"', escape: false);
    }

    $response->assertSeeTextInOrder(['Architecture', 'Interior Design', 'Construction', 'Renovation', 'Commercial Project', 'Residential Project', 'Other']);
    $response->assertSee('min="2026-11-02"', escape: false);
    $response->assertSeeText('Submit project inquiry');
});

it('offers the office phone number and email address beside the form', function () {
    useFoundrioFixture();

    $response = $this->get(route('project-inquiry.create'));

    $response->assertSee('href="tel:+8801813366009"', escape: false);
    $response->assertSee('href="mailto:info@foundrio-bd.com"', escape: false);
});

it('stores a valid inquiry as a new quote request and confirms it on a cleared form', function () {
    $response = $this->post(route('project-inquiry.store'), projectInquiryPayload());

    $response->assertRedirect(route('project-inquiry.create').'#inquiry-form');
    $response->assertSessionHasNoErrors();

    $this->assertDatabaseCount('inquiries', 1);
    $this->assertDatabaseHas('inquiries', [
        'type' => 'quote',
        'status' => 'new',
        'name' => 'Ayesha Rahman',
        'email' => 'ayesha@example.com',
        'phone' => '+880 1712-345678',
        'company' => 'Rahman Holdings',
        'project_type' => 'residential',
        'subject' => 'Six-storey family residence',
        'message' => 'A six-storey residence on a five katha plot in Bashundhara.',
        'budget' => '1_to_5_crore',
        'preferred_contact_method' => 'phone',
        'ip_address' => '127.0.0.1',
    ]);
    expect(Inquiry::sole()->expected_start_date->toDateString())->toBe('2026-12-01');

    $this->get(route('project-inquiry.create'))
        ->assertSeeText('Thank you — your project inquiry has been received.')
        ->assertDontSee('value="Ayesha Rahman"', escape: false);
});

it('accepts an inquiry without the optional phone number, company and start date', function () {
    $response = $this->post(route('project-inquiry.store'), projectInquiryPayload([
        'phone' => '',
        'company' => '',
        'expected_start_date' => '',
        'preferred_contact_method' => 'email',
    ]));

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('inquiries', [
        'email' => 'ayesha@example.com',
        'phone' => null,
        'company' => null,
        'expected_start_date' => null,
        'preferred_contact_method' => 'email',
    ]);
});

it('rejects an empty submission with a message for every required field', function () {
    $response = $this->post(route('project-inquiry.store'), []);

    $response->assertRedirect(route('project-inquiry.create').'#inquiry-form');
    $response->assertSessionHasErrors([
        'name' => 'Enter your full name.',
        'email' => 'Enter your email address.',
        'project_type' => 'Choose the type of project.',
        'subject' => 'Give your project a title.',
        'message' => 'Describe your project.',
        'budget' => 'Choose an estimated budget, or “Not sure yet”.',
        'preferred_contact_method' => 'Choose how you would like us to contact you.',
    ]);
    $response->assertSessionDoesntHaveErrors(['phone', 'company', 'expected_start_date']);
    $this->assertDatabaseEmpty('inquiries');
});

it('rejects an invalid value with a message for that field', function (string $field, string $value, string $message) {
    $response = $this->post(route('project-inquiry.store'), projectInquiryPayload([$field => $value]));

    $response->assertSessionHasErrors([$field => $message]);
    $this->assertDatabaseEmpty('inquiries');
})->with([
    'malformed email address' => ['email', 'not-an-email', 'Enter a valid email address.'],
    'phone number with letters' => ['phone', 'call me', 'Enter a valid phone number using digits, spaces, dashes or brackets.'],
    'unknown project type' => ['project_type', 'castle', 'The selected project type is invalid.'],
    'project title over 200 characters' => ['subject', str_repeat('a', 201), 'The project title field must not be greater than 200 characters.'],
    'description over 5,000 characters' => ['message', str_repeat('a', 5001), 'The project description field must not be greater than 5000 characters.'],
    'unknown budget' => ['budget', 'unlimited', 'The selected estimated budget is invalid.'],
    'start date in the past' => ['expected_start_date', '2026-11-01', 'The expected start date cannot be in the past.'],
    'start date in another format' => ['expected_start_date', '01/12/2026', 'Enter a valid date.'],
    'unknown contact method' => ['preferred_contact_method', 'fax', 'The selected preferred contact method is invalid.'],
]);

it('accepts a start date of today', function () {
    $this->post(route('project-inquiry.store'), projectInquiryPayload(['expected_start_date' => '2026-11-02']))
        ->assertSessionHasNoErrors();

    expect(Inquiry::sole()->expected_start_date->toDateString())->toBe('2026-11-02');
});

it('requires a phone number when the visitor asks to be called', function () {
    $response = $this->post(route('project-inquiry.store'), projectInquiryPayload([
        'phone' => '',
        'preferred_contact_method' => 'phone',
    ]));

    $response->assertSessionHasErrors(['phone' => 'Enter a phone number so we can call you, or choose email instead.']);
    $this->assertDatabaseEmpty('inquiries');
});

it('shows errors beside their fields and keeps the entered values after a failed submission', function () {
    $response = $this->followingRedirects()->post(route('project-inquiry.store'), projectInquiryPayload(['email' => 'not-an-email']));

    $response->assertOk();
    $response->assertSeeText('Some details need your attention.');
    $response->assertSee('aria-describedby="email-error"', escape: false);
    $response->assertSee('<p id="email-error" class="text-sm leading-relaxed text-red-300">Enter a valid email address.</p>', escape: false);
    $response->assertSee('value="Ayesha Rahman"', escape: false);
    $response->assertSee('value="not-an-email"', escape: false);
    $response->assertSee('<option value="residential" selected>', escape: false);
    $response->assertSee('<option value="1_to_5_crore" selected>', escape: false);
    $response->assertSeeText('A six-storey residence on a five katha plot in Bashundhara.');
});

it('escapes submitted values when it redisplays the form', function () {
    $response = $this->followingRedirects()->post(route('project-inquiry.store'), projectInquiryPayload([
        'email' => 'not-an-email',
        'name' => '<script>alert("xss")</script>',
        'message' => '</textarea><script>alert("xss")</script>',
    ]));

    $response->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', escape: false);
    $response->assertSee('&lt;/textarea&gt;', escape: false);
    $response->assertDontSee('<script>alert("xss")</script>', escape: false);
});

it('ignores the type, status, handler and request details sent in the payload', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->post(route('project-inquiry.store'), projectInquiryPayload([
        'type' => 'contact',
        'status' => 'contacted',
        'handled_by' => $admin->id,
        'read_at' => '2026-11-01 09:00:00',
        'ip_address' => '203.0.113.9',
        'user_agent' => 'Forged',
    ]));

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('inquiries', [
        'type' => 'quote',
        'status' => 'new',
        'handled_by' => null,
        'read_at' => null,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Symfony',
    ]);
});

it('limits a visitor to three inquiries a minute', function () {
    foreach (range(1, 3) as $attempt) {
        $this->post(route('project-inquiry.store'), projectInquiryPayload())->assertRedirect();
    }

    $this->post(route('project-inquiry.store'), projectInquiryPayload())->assertTooManyRequests();

    $this->assertDatabaseCount('inquiries', 3);
});
