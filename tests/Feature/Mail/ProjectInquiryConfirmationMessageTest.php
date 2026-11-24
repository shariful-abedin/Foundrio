<?php

/*
 * Tests for App\Mail\ProjectInquiryConfirmation: the envelope and templates of the
 * confirmation email a visitor receives after submitting a project inquiry
 * (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Mail/ProjectInquiryConfirmationMessageTest.php
 */

use App\Enums\InquiryProjectType;
use App\Mail\ProjectInquiryConfirmation;
use App\Models\Inquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('ProjectInquiryConfirmation::envelope', function () {
    // Expected: replies go to whatever office inbox is configured: with
    // projects@foundrio.test and the sender name "Foundrio Studio", the only reply-to
    // address is "Foundrio Studio <projects@foundrio.test>".
    it('sends replies to the configured office inbox', function () {
        config(['mail.inquiry_recipient' => 'projects@foundrio.test', 'mail.from.name' => 'Foundrio Studio']);

        $envelope = (new ProjectInquiryConfirmation(Inquiry::factory()->create()))->envelope();

        expect($envelope->replyTo)->toHaveCount(1)
            ->and($envelope->replyTo[0]->address)->toBe('projects@foundrio.test')
            ->and($envelope->replyTo[0]->name)->toBe('Foundrio Studio');
    });

    // Expected: the subject is always "Thank You for Choosing Foundrio – Project Request
    // Received!", whatever the visitor typed as the project title.
    it('uses a fixed subject that contains nothing the visitor typed', function () {
        $inquiry = Inquiry::factory()->create(['subject' => "Spam\r\nBcc: victim@example.com"]);

        $subject = (new ProjectInquiryConfirmation($inquiry))->envelope()->subject;

        expect($subject)->toBe('Thank You for Choosing Foundrio – Project Request Received!')
            ->not->toContain('Spam');
    });
});

describe('ProjectInquiryConfirmation::content', function () {
    // Expected: the HTML template "mail.project-inquiry.confirmation" and the plain-text
    // template "mail.project-inquiry.confirmation-text", with the website address
    // (route "home") and the configured office email.
    it('uses the visitor templates with the website and office addresses', function () {
        config(['mail.inquiry_recipient' => 'projects@foundrio.test']);

        $content = (new ProjectInquiryConfirmation(Inquiry::factory()->create()))->content();

        expect($content->view)->toBe('mail.project-inquiry.confirmation')
            ->and($content->text)->toBe('mail.project-inquiry.confirmation-text')
            ->and($content->with['websiteUrl'])->toBe(route('home'))
            ->and($content->with['officeEmail'])->toBe('projects@foundrio.test');
    });

    // Expected: the summary repeats only three rows: Project Name "Lakeview Residence",
    // Project Type "Residential Project" and Submitted Date "2 November 2026"; no phone,
    // budget or other personal details.
    it('summarizes only the project name, type and submission date', function () {
        $this->travelTo('2026-11-02 10:00:00');
        $inquiry = Inquiry::factory()->create(['subject' => 'Lakeview Residence', 'project_type' => InquiryProjectType::Residential]);

        $summary = (new ProjectInquiryConfirmation($inquiry))->content()->with['summary'];

        expect($summary)->toBe([
            'Project Name' => 'Lakeview Residence',
            'Project Type' => 'Residential Project',
            'Submitted Date' => '2 November 2026',
        ]);
    });
});
