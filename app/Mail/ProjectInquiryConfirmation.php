<?php

namespace App\Mail;

use App\Models\Inquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Confirms to a visitor that their "Start a project" inquiry was received.
 * Replies go to the office inbox. Sent by App\Services\ProjectInquiryMailer.
 */
class ProjectInquiryConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Inquiry $inquiry) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address(config('mail.inquiry_recipient'), config('mail.from.name'))],
            subject: 'Thank You for Choosing Foundrio – Project Request Received!',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.project-inquiry.confirmation',
            text: 'mail.project-inquiry.confirmation-text',
            with: [
                'summary' => [
                    'Project Name' => $this->inquiry->subject,
                    'Project Type' => $this->inquiry->project_type->label(),
                    'Submitted Date' => $this->inquiry->created_at->format('j F Y'),
                ],
                'websiteUrl' => route('home'),
                'officeEmail' => config('mail.inquiry_recipient'),
            ],
        );
    }
}
