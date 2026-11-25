<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent from System Settings to check the stored email server before (or
 * after) it is switched on. Uses the shared transactional email layout.
 */
class SystemTestMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array{address: string, name: string}  $sender
     */
    public function __construct(public array $sender, public string $recipientName) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address($this->sender['address'], $this->sender['name']),
            subject: 'Foundrio email server test',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.message',
            text: 'mail.message-text',
            with: [
                'subject' => 'Foundrio email server test',
                'heading' => 'Your email server works',
                'introLines' => [
                    "Hello {$this->recipientName},",
                    'This message was sent from the Super Admin panel to check the email server settings. If you can read it, the server accepted the message.',
                ],
                'code' => null,
                'outroLines' => [
                    'No action is needed. If you did not request this test, review the email settings and the audit log.',
                ],
            ],
        );
    }
}
