<?php

use App\Models\User;
use App\Services\Email\EmailAdapter;
use App\Services\Email\EmailMessage;
use App\Services\Email\EmailSenderInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('resolves the email sender to the adapter', function () {
    expect(app(EmailSenderInterface::class))->toBeInstanceOf(EmailAdapter::class);
});

it('delivers the message through Laravel mail with its recipient, subject, text and code', function () {
    $adapter = app(EmailAdapter::class);

    $adapter->send(new EmailMessage(
        to: 'jane@example.com',
        subject: 'Your code',
        heading: 'Reset your password',
        introLines: ['Enter this code to continue:'],
        code: '482913',
        outroLines: ['The code expires soon.'],
    ));

    $sent = app('mailer')->getSymfonyTransport()->messages();
    expect($sent)->toHaveCount(1);

    $email = $sent->first()->getOriginalMessage();
    expect($email->getTo()[0]->getAddress())->toBe('jane@example.com')
        ->and($email->getSubject())->toBe('Your code')
        ->and($email->getHtmlBody())->toContain('Reset your password', 'Enter this code to continue:', '482913', 'The code expires soon.')
        ->and($email->getTextBody())->toContain('Reset your password', '482913', 'The code expires soon.');
});

it('carries the password reset verification email', function () {
    $user = User::factory()->employee()->create();
    $adapter = $this->spy(EmailAdapter::class);

    $this->post(route('password.email'), ['email' => $user->email]);

    $adapter->shouldHaveReceived('send')->once()->with(Mockery::on(
        fn (EmailMessage $message): bool => $message->to === $user->email && preg_match('/^\d{6}$/', (string) $message->code) === 1,
    ));
});
