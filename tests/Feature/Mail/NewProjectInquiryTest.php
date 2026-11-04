<?php

use App\Enums\ContactMethod;
use App\Enums\InquiryBudget;
use App\Enums\InquiryProjectType;
use App\Mail\NewProjectInquiry;
use App\Models\Inquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-11-02 10:00:00');
});

it('gives the office every detail of the submission and a way to reply and review it', function () {
    $inquiry = Inquiry::factory()->create([
        'name' => 'Ayesha Rahman',
        'email' => 'ayesha@example.com',
        'phone' => '+880 1712-345678',
        'company' => 'Rahman Holdings',
        'project_type' => InquiryProjectType::Residential,
        'subject' => 'Six-storey family residence',
        'project_location' => 'Plot 12, Road 5, Bashundhara R/A, Dhaka',
        'message' => "A six-storey residence.\nFive katha plot in Bashundhara.",
        'budget' => InquiryBudget::OneToFiveCrore,
        'expected_start_date' => '2026-12-01',
        'preferred_contact_method' => ContactMethod::Phone,
    ]);

    $mail = new NewProjectInquiry($inquiry);

    $mail->assertHasSubject('New Project Submission – Six-storey family residence');
    $mail->assertHasReplyTo('ayesha@example.com', 'Ayesha Rahman');
    $mail->assertSeeInOrderInHtml([
        'Hello Foundrio Team,',
        'A new project request has been submitted through your website.',
        'Please review the project details and contact the client as soon as possible.',
        'Reference', $inquiry->reference(),
        'Customer Name', 'Ayesha Rahman',
        'Customer Email', 'ayesha@example.com',
        'Phone Number', '+880 1712-345678',
        'Company', 'Rahman Holdings',
        'Project Name', 'Six-storey family residence',
        'Project Category', 'Residential Project',
        'Project Location', 'Plot 12, Road 5, Bashundhara R/A, Dhaka',
        'Budget', 'BDT 1 crore – 5 crore',
        'Expected Start Date', '1 December 2026',
        'Preferred Contact', 'Phone',
        'Submission Date & Time', '2 November 2026, 10:00 AM',
        'Project Description',
    ]);
    $mail->assertSeeInHtml("A six-storey residence.<br />\nFive katha plot in Bashundhara.", false);
    $mail->assertSeeInHtml('href="'.route('admin.inquiries.show', $inquiry).'"', false);
    $mail->assertSeeInOrderInText([
        'Customer Name: Ayesha Rahman',
        'Customer Email: ayesha@example.com',
        'Phone Number: +880 1712-345678',
        'Budget: BDT 1 crore – 5 crore',
        'Submission Date & Time: 2 November 2026, 10:00 AM',
        "Project Description:\nA six-storey residence.\nFive katha plot in Bashundhara.",
        route('admin.inquiries.show', $inquiry),
    ]);
});

it('marks the optional details the visitor left blank as not provided', function () {
    $inquiry = Inquiry::factory()->create([
        'phone' => null,
        'company' => null,
        'expected_start_date' => null,
    ]);

    (new NewProjectInquiry($inquiry))->assertSeeInOrderInText([
        'Phone Number: Not provided',
        'Company: Not provided',
        'Expected Start Date: Not provided',
    ]);
});

it('keeps line breaks in the project title out of the subject header', function () {
    $inquiry = Inquiry::factory()->create(['subject' => "Office fit-out\r\nBcc: someone@example.com"]);

    (new NewProjectInquiry($inquiry))->assertHasSubject('New Project Submission – Office fit-out Bcc: someone@example.com');
});

it('escapes the visitor’s answers in the HTML', function () {
    $inquiry = Inquiry::factory()->create([
        'name' => '<img src=x onerror=alert(1)>',
        'message' => '<script>alert(1)</script>',
    ]);

    $mail = new NewProjectInquiry($inquiry);

    $mail->assertDontSeeInHtml('<img src=x onerror=alert(1)>', false);
    $mail->assertDontSeeInHtml('<script>alert(1)</script>', false);
    $mail->assertSeeInHtml('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});
