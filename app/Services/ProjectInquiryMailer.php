<?php

namespace App\Services;

use App\Mail\NewProjectInquiry;
use App\Mail\ProjectInquiryConfirmation;
use App\Models\Inquiry;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Emails a stored "Start a project" inquiry: a confirmation to the visitor
 * and a notification to the office inbox (`mail.inquiry_recipient`).
 *
 * Messages are sent immediately, not queued, so the form can tell the
 * visitor whether their confirmation went out. A failed delivery is logged
 * and never thrown: the inquiry is already saved and staff still see it in
 * the admin panel.
 */
class ProjectInquiryMailer
{
    /**
     * Send the visitor their confirmation. Returns whether it was sent.
     */
    public function sendConfirmation(Inquiry $inquiry): bool
    {
        return $this->deliver($inquiry, new Address($inquiry->email, $inquiry->name), new ProjectInquiryConfirmation($inquiry));
    }

    /**
     * Notify the office inbox of the inquiry. Returns whether it was sent.
     */
    public function notifyOffice(Inquiry $inquiry): bool
    {
        return $this->deliver($inquiry, config('mail.inquiry_recipient'), new NewProjectInquiry($inquiry));
    }

    private function deliver(Inquiry $inquiry, Address|string $recipient, Mailable $mailable): bool
    {
        try {
            Mail::to($recipient)->send($mailable);
        } catch (Throwable $exception) {
            // The recipient's address is left out of the log; the inquiry id leads to it.
            Log::error('Project inquiry email could not be sent.', [
                'inquiry_id' => $inquiry->id,
                'mailable' => $mailable::class,
                'exception' => $exception,
            ]);

            return false;
        }

        return true;
    }
}
