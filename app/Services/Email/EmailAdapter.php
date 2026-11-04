<?php

namespace App\Services\Email;

use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Mail\Mailable;

/**
 * Adapter pattern, Adapter: sends the application's EmailMessage through
 * Laravel's mail system, which delivers it over SMTP as configured in .env.
 *
 * Laravel's Mailer (the adaptee) cannot send an EmailMessage; it sends
 * Mailable objects that carry a recipient, a subject and templates. This
 * class translates one into the other and hands the result to the Mailer.
 */
class EmailAdapter implements EmailSenderInterface
{
    public function __construct(private Mailer $mailer) {}

    public function send(EmailMessage $message): void
    {
        $data = [
            'subject' => $message->subject,
            'heading' => $message->heading,
            'introLines' => $message->introLines,
            'code' => $message->code,
            'outroLines' => $message->outroLines,
        ];

        $mailable = (new Mailable)
            ->to($message->to)
            ->subject($message->subject)
            ->view('mail.message', $data)
            ->text('mail.message-text', $data);

        $this->mailer->send($mailable);
    }
}
