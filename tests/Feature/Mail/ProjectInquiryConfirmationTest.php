<?php

use App\Enums\InquiryProjectType;
use App\Mail\ProjectInquiryConfirmation;
use App\Models\Inquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-11-02 10:00:00');
    config(['mail.inquiry_recipient' => 'office@foundrio.test', 'mail.from.name' => 'Foundrio']);
});

it('thanks the visitor by name and summarizes the submission', function () {
    $inquiry = Inquiry::factory()->create([
        'name' => 'Ayesha Rahman',
        'subject' => 'Six-storey family residence',
        'project_type' => InquiryProjectType::Residential,
    ]);

    $mail = new ProjectInquiryConfirmation($inquiry);

    $mail->assertHasSubject('Thank You for Choosing Foundrio – Project Request Received!');
    $mail->assertHasReplyTo('office@foundrio.test', 'Foundrio');
    $mail->assertSeeInOrderInHtml([
        'Hello Ayesha Rahman,',
        'We have successfully received your project request.',
        'Project Name', 'Six-storey family residence',
        'Project Type', 'Residential Project',
        'Submitted Date', '2 November 2026',
        'feel free to reply to this email',
        'Foundrio Team',
    ]);
    $mail->assertSeeInHtml('href="'.route('home').'"', false);
    $mail->assertSeeInHtml('href="mailto:office@foundrio.test"', false);
    $mail->assertSeeInOrderInText([
        'Hello Ayesha Rahman,',
        '- Project Name: Six-storey family residence',
        '- Project Type: Residential Project',
        '- Submitted Date: 2 November 2026',
        'Website: '.route('home'),
        'Email: office@foundrio.test',
    ]);
});

it('escapes the visitor’s answers in the HTML and keeps them readable in the plain text', function () {
    $inquiry = Inquiry::factory()->create([
        'name' => '<script>alert(1)</script>',
        'subject' => 'Rahman & Sons tower',
    ]);

    $mail = new ProjectInquiryConfirmation($inquiry);

    $mail->assertDontSeeInHtml('<script>alert(1)</script>', false);
    $mail->assertSeeInHtml('Hello &lt;script&gt;alert(1)&lt;/script&gt;,', false);
    $mail->assertSeeInHtml('Rahman &amp; Sons tower', false);
    $mail->assertSeeInText('- Project Name: Rahman & Sons tower');
});
