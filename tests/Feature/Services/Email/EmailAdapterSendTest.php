<?php

/*
 * Tests for App\Services\Email\EmailAdapter::send: how the Adapter turns the
 * application's EmailMessage into the Mailable that Laravel's mailer sends
 * (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Services/Email/EmailAdapterSendTest.php
 */

use App\Services\Email\EmailAdapter;
use App\Services\Email\EmailMessage;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Mail\Mailable;

describe('EmailAdapter::send', function () {
    // Expected: the mailer receives exactly one Mailable, addressed to jane@example.com
    // with the subject "Your code", the HTML template "mail.message", the plain-text
    // template "mail.message-text" and every part of the message as template data.
    it('translates the message into one Mailable for the mailer', function () {
        $sent = [];
        $mailer = Mockery::mock(Mailer::class);
        $mailer->shouldReceive('send')->once()->andReturnUsing(function (Mailable $mailable) use (&$sent) {
            $sent[] = $mailable;

            return null;
        });

        (new EmailAdapter($mailer))->send(new EmailMessage(
            to: 'jane@example.com',
            subject: 'Your code',
            heading: 'Reset your password',
            introLines: ['Enter this code to continue:'],
            code: '482913',
            outroLines: ['The code expires soon.'],
        ));

        expect($sent)->toHaveCount(1);
        $mailable = $sent[0];
        expect($mailable->hasTo('jane@example.com'))->toBeTrue()
            ->and($mailable->hasSubject('Your code'))->toBeTrue()
            ->and($mailable->view)->toBe('mail.message')
            ->and($mailable->textView)->toBe('mail.message-text')
            ->and($mailable->viewData)->toBe([
                'subject' => 'Your code',
                'heading' => 'Reset your password',
                'introLines' => ['Enter this code to continue:'],
                'code' => '482913',
                'outroLines' => ['The code expires soon.'],
            ]);
    });

    // Expected: a message without a code or closing lines is still sent once; its text
    // shows the heading and intro and no code, and its data holds code null and no
    // closing lines.
    it('sends a message that has no code and no closing lines', function () {
        $sent = [];
        $mailer = Mockery::mock(Mailer::class);
        $mailer->shouldReceive('send')->once()->andReturnUsing(function (Mailable $mailable) use (&$sent) {
            $sent[] = $mailable;

            return null;
        });

        (new EmailAdapter($mailer))->send(new EmailMessage(
            to: 'omar@example.com',
            subject: 'Password changed',
            heading: 'Your password was changed',
            introLines: ['If this was not you, contact an administrator.'],
        ));

        $mailable = $sent[0];
        expect($mailable->viewData['code'])->toBeNull()
            ->and($mailable->viewData['outroLines'])->toBe([]);
        $mailable->assertSeeInOrderInText(['Your password was changed', 'If this was not you, contact an administrator.', 'Regards,']);
        $mailable->assertDontSeeInHtml('letter-spacing:0.4em', false);
    });
});
