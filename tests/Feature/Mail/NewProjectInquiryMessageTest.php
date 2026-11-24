<?php

/*
 * Tests for App\Mail\NewProjectInquiry: the envelope, templates and detail rows of
 * the email that tells the office about a new project inquiry (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Mail/NewProjectInquiryMessageTest.php
 */

use App\Enums\ContactMethod;
use App\Enums\InquiryBudget;
use App\Enums\InquiryProjectType;
use App\Mail\NewProjectInquiry;
use App\Models\Inquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailables\Address;

uses(RefreshDatabase::class);

describe('NewProjectInquiry::envelope', function () {
    // Expected: tabs, repeated spaces and spaces at the ends of the visitor's title are
    // squeezed: "New Project Submission – Office fit-out phase 2".
    it('squeezes the spacing of the project title in the subject', function () {
        $inquiry = Inquiry::factory()->create(['subject' => "  Office \t\t fit-out    phase 2  "]);

        expect((new NewProjectInquiry($inquiry))->envelope()->subject)->toBe('New Project Submission – Office fit-out phase 2');
    });

    // Expected: exactly one reply-to address, the visitor's (ayesha@example.com, "Ayesha
    // Rahman"), and no recipients on the envelope itself; the mailer adds the office.
    it('sends replies only to the visitor and names no recipients itself', function () {
        $inquiry = Inquiry::factory()->create(['name' => 'Ayesha Rahman', 'email' => 'ayesha@example.com']);

        $envelope = (new NewProjectInquiry($inquiry))->envelope();

        expect($envelope->replyTo)->toHaveCount(1)
            ->and($envelope->replyTo[0])->toBeInstanceOf(Address::class)
            ->and($envelope->replyTo[0]->address)->toBe('ayesha@example.com')
            ->and($envelope->replyTo[0]->name)->toBe('Ayesha Rahman')
            ->and($envelope->to)->toBe([])
            ->and($envelope->cc)->toBe([])
            ->and($envelope->bcc)->toBe([]);
    });
});

describe('NewProjectInquiry::content', function () {
    // Expected: the HTML template "mail.project-inquiry.new" and the plain-text template
    // "mail.project-inquiry.new-text", given exactly the "details" and "reviewUrl" values.
    it('uses the office HTML and plain-text templates', function () {
        $content = (new NewProjectInquiry(Inquiry::factory()->create()))->content();

        expect($content->view)->toBe('mail.project-inquiry.new')
            ->and($content->text)->toBe('mail.project-inquiry.new-text')
            ->and(array_keys($content->with))->toBe(['details', 'reviewUrl']);
    });

    // Expected: the review link is the absolute admin address of this inquiry
    // (route admin.inquiries.show), ending in "/admin/inquiries/{id}".
    it('links to the inquiry in the admin panel', function () {
        $inquiry = Inquiry::factory()->create();

        $reviewUrl = (new NewProjectInquiry($inquiry))->content()->with['reviewUrl'];

        expect($reviewUrl)->toBe(route('admin.inquiries.show', $inquiry))
            ->toStartWith(config('app.url'))
            ->toEndWith("/admin/inquiries/{$inquiry->id}");
    });
});

describe('NewProjectInquiry::details (private, via content)', function () {
    // Expected: exactly twelve rows, in this order: Reference, Customer Name, Customer
    // Email, Phone Number, Company, Project Name, Project Category, Project Location,
    // Budget, Expected Start Date, Preferred Contact, Submission Date & Time.
    it('lists the twelve submission rows in a fixed order', function () {
        $details = (new NewProjectInquiry(Inquiry::factory()->create()))->content()->with['details'];

        expect(array_keys($details))->toBe([
            'Reference', 'Customer Name', 'Customer Email', 'Phone Number', 'Company', 'Project Name',
            'Project Category', 'Project Location', 'Budget', 'Expected Start Date', 'Preferred Contact', 'Submission Date & Time',
        ]);
    });

    // Expected: a blank location reads "Not provided", the enums read as labels ("Interior
    // Design", "Not sure yet", "Email"), the reference is "#" plus the padded id and the
    // time reads "2 November 2026, 3:45 PM" followed by the application's time zone,
    // e.g. "(Asia/Dhaka)".
    it('turns stored values into readable text', function () {
        $this->travelTo('2026-11-02 15:45:00');
        $inquiry = Inquiry::factory()->create([
            'project_location' => null,
            'project_type' => InquiryProjectType::InteriorDesign,
            'budget' => InquiryBudget::Undecided,
            'preferred_contact_method' => ContactMethod::Email,
        ]);

        $details = (new NewProjectInquiry($inquiry))->content()->with['details'];

        expect($details)
            ->toMatchArray([
                'Reference' => '#'.str_pad((string) $inquiry->id, 4, '0', STR_PAD_LEFT),
                'Project Category' => 'Interior Design',
                'Project Location' => 'Not provided',
                'Budget' => 'Not sure yet',
                'Preferred Contact' => 'Email',
                'Submission Date & Time' => '2 November 2026, 3:45 PM ('.config('app.timezone').')',
            ]);
    });
});
