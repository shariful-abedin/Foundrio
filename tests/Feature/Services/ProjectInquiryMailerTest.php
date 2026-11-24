<?php

/*
 * Tests for App\Services\ProjectInquiryMailer: emailing a stored project inquiry to the
 * visitor and to the office, and what happens when sending fails (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Services/ProjectInquiryMailerTest.php
 */

use App\Mail\NewProjectInquiry;
use App\Mail\ProjectInquiryConfirmation;
use App\Models\Inquiry;
use App\Services\ProjectInquiryMailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['mail.inquiry_recipient' => 'office@foundrio.test']);
    $this->inquiry = Inquiry::factory()->create(['name' => 'Ayesha Rahman', 'email' => 'ayesha@example.com']);
});

describe('ProjectInquiryMailer::sendConfirmation', function () {
    // Expected: returns true and sends exactly one email, the confirmation, to
    // "Ayesha Rahman <ayesha@example.com>", and nothing to the office.
    it('sends the visitor their confirmation and reports success', function () {
        Mail::fake();

        expect(app(ProjectInquiryMailer::class)->sendConfirmation($this->inquiry))->toBeTrue();

        Mail::assertSentCount(1);
        Mail::assertSent(ProjectInquiryConfirmation::class, fn (ProjectInquiryConfirmation $mail): bool => $mail->hasTo('ayesha@example.com', 'Ayesha Rahman')
            && $mail->inquiry->is($this->inquiry));
        Mail::assertNotSent(NewProjectInquiry::class);
    });

    // Expected: when the mail server refuses the message, it returns false instead of
    // throwing, so the visitor's saved inquiry is not lost.
    it('reports failure instead of throwing when the email cannot be sent', function () {
        Log::spy();
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP connection refused'));

        expect(app(ProjectInquiryMailer::class)->sendConfirmation($this->inquiry))->toBeFalse();
    });
});

describe('ProjectInquiryMailer::notifyOffice', function () {
    // Expected: returns true and sends exactly one email, the new-inquiry notice, to the
    // configured office inbox office@foundrio.test and not to the visitor.
    it('notifies the configured office inbox and reports success', function () {
        Mail::fake();

        expect(app(ProjectInquiryMailer::class)->notifyOffice($this->inquiry))->toBeTrue();

        Mail::assertSentCount(1);
        Mail::assertSent(NewProjectInquiry::class, fn (NewProjectInquiry $mail): bool => $mail->hasTo('office@foundrio.test')
            && ! $mail->hasTo('ayesha@example.com'));
    });

    // Expected: when the mail server refuses the message, it returns false instead of
    // throwing.
    it('reports failure instead of throwing when the office cannot be notified', function () {
        Log::spy();
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP connection refused'));

        expect(app(ProjectInquiryMailer::class)->notifyOffice($this->inquiry))->toBeFalse();
    });
});

describe('ProjectInquiryMailer::deliver (private, via sendConfirmation and notifyOffice)', function () {
    // Expected: both emails are sent straight away, none is put on the queue.
    it('sends immediately rather than queueing', function () {
        Mail::fake();
        $mailer = app(ProjectInquiryMailer::class);

        $mailer->sendConfirmation($this->inquiry);
        $mailer->notifyOffice($this->inquiry);

        Mail::assertSentCount(2);
        Mail::assertNothingQueued();
    });

    // Expected: a failure is logged once as "Project inquiry email could not be sent."
    // with only the inquiry id, the email class (NewProjectInquiry) and the exception; the
    // recipient's address is not in the log.
    it('logs a failure with the inquiry id but without the recipient\'s address', function () {
        Log::spy();
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP connection refused'));

        app(ProjectInquiryMailer::class)->notifyOffice($this->inquiry);

        Log::shouldHaveReceived('error')->once()->with('Project inquiry email could not be sent.', Mockery::on(
            fn (array $context): bool => array_keys($context) === ['inquiry_id', 'mailable', 'exception']
                && $context['inquiry_id'] === $this->inquiry->id
                && $context['mailable'] === NewProjectInquiry::class
                && $context['exception']->getMessage() === 'SMTP connection refused',
        ));
    });
});
