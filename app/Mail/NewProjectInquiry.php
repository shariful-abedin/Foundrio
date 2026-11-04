<?php

namespace App\Mail;

use App\Models\Inquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * Tells the office inbox about a new "Start a project" inquiry. Replies go
 * straight to the visitor. Sent by App\Services\ProjectInquiryMailer.
 */
class NewProjectInquiry extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Inquiry $inquiry) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->inquiry->email, $this->inquiry->name)],
            // Squished so line breaks in the visitor's title never reach the header.
            subject: 'New Project Submission – '.Str::squish($this->inquiry->subject),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.project-inquiry.new',
            text: 'mail.project-inquiry.new-text',
            with: [
                'details' => $this->details(),
                'reviewUrl' => route('admin.inquiries.show', $this->inquiry),
            ],
        );
    }

    /**
     * The submission as label => value rows. Optional answers the visitor
     * left blank read "Not provided".
     *
     * @return array<string, string>
     */
    private function details(): array
    {
        $inquiry = $this->inquiry;

        return [
            'Reference' => $inquiry->reference(),
            'Customer Name' => $inquiry->name,
            'Customer Email' => $inquiry->email,
            'Phone Number' => $inquiry->phone ?? 'Not provided',
            'Company' => $inquiry->company ?? 'Not provided',
            'Project Name' => $inquiry->subject,
            'Project Category' => $inquiry->project_type->label(),
            'Project Location' => $inquiry->project_location ?? 'Not provided',
            'Budget' => $inquiry->budget->label(),
            'Expected Start Date' => $inquiry->expected_start_date?->format('j F Y') ?? 'Not provided',
            'Preferred Contact' => $inquiry->preferred_contact_method->label(),
            'Submission Date & Time' => $inquiry->created_at->format('j F Y, g:i A (e)'),
        ];
    }
}
