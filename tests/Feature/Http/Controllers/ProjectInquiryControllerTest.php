<?php

use App\Mail\NewProjectInquiry;
use App\Mail\ProjectInquiryConfirmation;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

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
        'project_location' => 'Plot 12, Road 5, Bashundhara R/A, Dhaka',
        'message' => 'A six-storey residence on a five katha plot in Bashundhara.',
        'budget' => '1_to_5_crore',
        'expected_start_date' => '2026-12-01',
        'preferred_contact_method' => 'phone',
        ...$overrides,
    ];
}

/**
 * Sends mail through a transport that rejects the given recipients, as an
 * unreachable or misconfigured SMTP server would.
 */
function failMailDeliveryTo(string ...$addresses): void
{
    Mail::extend('failing', fn (): AbstractTransport => new class($addresses) extends AbstractTransport
    {
        /**
         * @param  list<string>  $addresses
         */
        public function __construct(private array $addresses)
        {
            parent::__construct();
        }

        protected function doSend(SentMessage $message): void
        {
            foreach ($message->getEnvelope()->getRecipients() as $recipient) {
                if (in_array($recipient->getAddress(), $this->addresses, true)) {
                    throw new TransportException('Connection could not be established with host "smtp.gmail.com:587".');
                }
            }
        }

        public function __toString(): string
        {
            return 'failing://';
        }
    });

    config(['mail.default' => 'failing', 'mail.mailers.failing' => ['transport' => 'failing']]);
}

it('renders the project inquiry form with a CSRF token, all 11 fields and the project types', function () {
    $response = $this->get(route('project-inquiry.create'));

    $response->assertOk();
    $response->assertSeeText(['Tell us about', 'your project.']);
    $response->assertSee('action="'.route('project-inquiry.store').'"', escape: false);
    $response->assertSee('name="_token"', escape: false);

    foreach (['name', 'email', 'phone', 'company', 'project_type', 'subject', 'project_location', 'message', 'budget', 'expected_start_date', 'preferred_contact_method'] as $field) {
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
        'project_location' => 'Plot 12, Road 5, Bashundhara R/A, Dhaka',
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
        'project_location' => 'Enter where the project is, such as the site address or area.',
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
    'project location over 255 characters' => ['project_location', str_repeat('a', 256), 'The project location field must not be greater than 255 characters.'],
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
        $this->post(route('project-inquiry.store'), projectInquiryPayload(['subject' => "Project {$attempt}"]))->assertRedirect();
    }

    $this->post(route('project-inquiry.store'), projectInquiryPayload(['subject' => 'Project 4']))->assertTooManyRequests();

    $this->assertDatabaseCount('inquiries', 3);
});

it('emails the visitor a confirmation and notifies the office as soon as the inquiry is stored', function () {
    Mail::fake();
    config(['mail.inquiry_recipient' => 'office@foundrio.test']);

    $response = $this->post(route('project-inquiry.store'), projectInquiryPayload());

    $response->assertSessionHas('status', 'project-inquiry-submitted');
    $inquiry = Inquiry::sole();

    Mail::assertSentCount(2);
    Mail::assertNothingQueued();
    Mail::assertSent(ProjectInquiryConfirmation::class, fn (ProjectInquiryConfirmation $mail): bool => $mail->hasTo('ayesha@example.com', 'Ayesha Rahman') && $mail->inquiry->is($inquiry));
    Mail::assertSent(NewProjectInquiry::class, fn (NewProjectInquiry $mail): bool => $mail->hasTo('office@foundrio.test') && $mail->inquiry->is($inquiry));

    $this->get(route('project-inquiry.create'))
        ->assertSeeText('Thank you — your project inquiry has been received.')
        ->assertSeeText('We have emailed you a confirmation.');
});

it('stores and emails an accidental repeat of the same submission only once', function () {
    Mail::fake();

    $this->post(route('project-inquiry.store'), projectInquiryPayload())->assertSessionHas('status', 'project-inquiry-submitted');

    $response = $this->post(route('project-inquiry.store'), projectInquiryPayload());

    $response->assertRedirect(route('project-inquiry.create').'#inquiry-form');
    $response->assertSessionHas('status', 'project-inquiry-submitted');
    $this->assertDatabaseCount('inquiries', 1);
    Mail::assertSent(ProjectInquiryConfirmation::class, 1);
    Mail::assertSent(NewProjectInquiry::class, 1);
});

it('accepts a different inquiry from the same visitor straight away', function () {
    Mail::fake();

    $this->post(route('project-inquiry.store'), projectInquiryPayload());
    $this->post(route('project-inquiry.store'), projectInquiryPayload(['subject' => 'Rooftop extension']));

    $this->assertDatabaseCount('inquiries', 2);
    Mail::assertSent(ProjectInquiryConfirmation::class, 2);
});

it('accepts the same inquiry again after ten minutes', function () {
    Mail::fake();

    $this->post(route('project-inquiry.store'), projectInquiryPayload());
    $this->travel(11)->minutes();
    $this->post(route('project-inquiry.store'), projectInquiryPayload());

    $this->assertDatabaseCount('inquiries', 2);
});

it('keeps the inquiry, logs the errors and tells the visitor when no email can be sent', function () {
    config(['mail.inquiry_recipient' => 'office@foundrio.test']);
    failMailDeliveryTo('ayesha@example.com', 'office@foundrio.test');
    Log::spy();

    $response = $this->post(route('project-inquiry.store'), projectInquiryPayload());

    $response->assertRedirect(route('project-inquiry.create').'#inquiry-form');
    $response->assertSessionHas('status', 'project-inquiry-confirmation-failed');
    $inquiry = Inquiry::sole();
    expect($inquiry->email)->toBe('ayesha@example.com');

    foreach ([ProjectInquiryConfirmation::class, NewProjectInquiry::class] as $mailable) {
        Log::shouldHaveReceived('error')->withArgs(fn (string $message, array $context): bool => $message === 'Project inquiry email could not be sent.'
            && $context['inquiry_id'] === $inquiry->id
            && $context['mailable'] === $mailable
            && $context['exception'] instanceof TransportException)->once();
    }

    $this->get(route('project-inquiry.create'))
        ->assertSeeText('Thank you — your project inquiry has been received.')
        ->assertSeeText('Your inquiry has been saved, but we could not send your confirmation email just now.')
        ->assertDontSeeText('We have emailed you a confirmation.');
});

it('repeats the first outcome without emailing again when a failed submission is resent', function () {
    failMailDeliveryTo('ayesha@example.com');

    $this->post(route('project-inquiry.store'), projectInquiryPayload());

    Mail::fake();
    $this->post(route('project-inquiry.store'), projectInquiryPayload())
        ->assertSessionHas('status', 'project-inquiry-confirmation-failed');

    $this->assertDatabaseCount('inquiries', 1);
    Mail::assertNothingSent();
});

it('still confirms to the visitor when only the office notification fails', function () {
    config(['mail.inquiry_recipient' => 'office@foundrio.test']);
    failMailDeliveryTo('office@foundrio.test');
    Log::spy();

    $this->post(route('project-inquiry.store'), projectInquiryPayload())
        ->assertSessionHas('status', 'project-inquiry-submitted');

    $this->assertDatabaseCount('inquiries', 1);
    Log::shouldHaveReceived('error')->withArgs(fn (string $message, array $context): bool => $context['mailable'] === NewProjectInquiry::class)->once();
});

it('keeps the entered details, shows a general message and logs the cause when the inquiry cannot be saved', function () {
    Mail::fake();
    $exceptions = Exceptions::fake();
    Inquiry::creating(fn () => throw new RuntimeException('SQLSTATE[HY000] [2002] Connection refused'));

    $response = $this->post(route('project-inquiry.store'), projectInquiryPayload());

    $response->assertRedirect(route('project-inquiry.create').'#inquiry-form');
    $response->assertSessionHas('status', 'project-inquiry-failed');
    $response->assertSessionHasInput('subject', 'Six-storey family residence');
    $exceptions->assertReported(fn (RuntimeException $exception): bool => str_contains($exception->getMessage(), 'Connection refused'));
    $this->assertDatabaseEmpty('inquiries');
    Mail::assertNothingSent();

    $this->get(route('project-inquiry.create'))
        ->assertSeeText(config('pages.project_inquiry.failed'))
        ->assertSee('value="Six-storey family residence"', escape: false)
        ->assertDontSeeText('Connection refused');
});

it('lets the visitor send the form again when the inquiry could not be saved', function () {
    Mail::fake();
    Exceptions::fake();
    Inquiry::creating(fn () => throw new RuntimeException('Database unavailable.'));

    $this->post(route('project-inquiry.store'), projectInquiryPayload())
        ->assertSessionHas('status', 'project-inquiry-failed');
    Mail::assertNothingSent();

    Inquiry::flushEventListeners();

    $this->post(route('project-inquiry.store'), projectInquiryPayload())
        ->assertSessionHas('status', 'project-inquiry-submitted');
    $this->assertDatabaseCount('inquiries', 1);
    Mail::assertSent(ProjectInquiryConfirmation::class, 1);
});

it('answers a JSON client with 201 and the confirmation message when the inquiry is stored', function () {
    Mail::fake();

    $response = $this->postJson(route('project-inquiry.store'), projectInquiryPayload());

    $response->assertCreated();
    $response->assertExactJson([
        'message' => 'Thank you — your project inquiry has been received.',
        'detail' => config('pages.project_inquiry.success.text'),
        'confirmation_sent' => true,
    ]);
    $this->assertDatabaseHas('inquiries', ['email' => 'ayesha@example.com', 'project_location' => 'Plot 12, Road 5, Bashundhara R/A, Dhaka']);
});

it('answers a JSON client with 422 and a message for each invalid field', function () {
    $response = $this->postJson(route('project-inquiry.store'), projectInquiryPayload(['email' => 'not-an-email', 'project_location' => '']));

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors([
        'email' => 'Enter a valid email address.',
        'project_location' => 'Enter where the project is, such as the site address or area.',
    ]);
    $this->assertDatabaseEmpty('inquiries');
});

it('answers a repeated JSON submission with 200 without storing it again', function () {
    Mail::fake();
    $this->postJson(route('project-inquiry.store'), projectInquiryPayload())->assertCreated();

    $response = $this->postJson(route('project-inquiry.store'), projectInquiryPayload());

    $response->assertOk();
    $response->assertJsonPath('message', 'Thank you — your project inquiry has been received.');
    $this->assertDatabaseCount('inquiries', 1);
});

it('answers a JSON client with 500 and a general message, without error details, when the inquiry cannot be saved', function () {
    Exceptions::fake();
    Inquiry::creating(fn () => throw new RuntimeException('SQLSTATE[HY000] [2002] Connection refused'));

    $response = $this->postJson(route('project-inquiry.store'), projectInquiryPayload());

    $response->assertInternalServerError();
    $response->assertExactJson(['message' => config('pages.project_inquiry.failed')]);
});

it('answers a JSON client with 429 once the rate limit is reached', function () {
    foreach (range(1, 3) as $attempt) {
        $this->postJson(route('project-inquiry.store'), projectInquiryPayload(['subject' => "Project {$attempt}"]));
    }

    $this->postJson(route('project-inquiry.store'), projectInquiryPayload(['subject' => 'Project 4']))->assertTooManyRequests();
    $this->assertDatabaseCount('inquiries', 3);
});

it('rejects a submission without a valid CSRF token', function () {
    // The suite normally skips CSRF checks; turn them back on for this test.
    $this->app->bind(PreventRequestForgery::class, fn (Application $app): PreventRequestForgery => new class($app, $app->make(Encrypter::class)) extends PreventRequestForgery
    {
        protected function runningUnitTests(): bool
        {
            return false;
        }
    });

    $response = $this->post(route('project-inquiry.store'), projectInquiryPayload(), ['Sec-Fetch-Site' => 'cross-site']);

    $response->assertStatus(419);
    $this->assertDatabaseEmpty('inquiries');
});

/*
 * Phase 2 (Group 1) tests: one describe block per application method.
 * Run only these: php artisan test tests/Feature/Http/Controllers/ProjectInquiryControllerTest.php --filter="ProjectInquiryController::"
 */
describe('ProjectInquiryController::submitted (private, via store)', function () {
    // Expected: 201 Created with confirmation_sent false and the "confirmation failed"
    // text; the inquiry is saved.
    it('tells a JSON client when the inquiry was stored but the confirmation email could not be sent', function () {
        failMailDeliveryTo('ayesha@example.com');
        Log::spy();

        $response = $this->postJson(route('project-inquiry.store'), projectInquiryPayload());

        $response->assertCreated()->assertExactJson([
            'message' => config('pages.project_inquiry.success.title'),
            'detail' => config('pages.project_inquiry.success.confirmation_failed'),
            'confirmation_sent' => false,
        ]);
        $this->assertDatabaseCount('inquiries', 1);
    });

    // Expected: redirect to /project-inquiry#inquiry-form with status
    // "project-inquiry-submitted".
    it('returns a browser to the form section with the outcome in the session', function () {
        Mail::fake();

        $this->post(route('project-inquiry.store'), projectInquiryPayload())
            ->assertRedirect(route('project-inquiry.create').'#inquiry-form')
            ->assertSessionHas('status', 'project-inquiry-submitted');
    });
});

describe('ProjectInquiryController::notStored (private, via store)', function () {
    // Expected: 500 with the general failure message; nothing is saved and no email is
    // sent.
    it('answers a JSON client with 500 and a general message when the inquiry cannot be saved', function () {
        Mail::fake();
        Exceptions::fake();
        Inquiry::creating(fn () => throw new RuntimeException('SQLSTATE[HY000] [2002] Connection refused'));

        $this->postJson(route('project-inquiry.store'), projectInquiryPayload())
            ->assertStatus(500)
            ->assertExactJson(['message' => config('pages.project_inquiry.failed')]);
        $this->assertDatabaseEmpty('inquiries');
        Mail::assertNothingSent();
    });
});
