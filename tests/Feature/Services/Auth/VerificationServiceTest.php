<?php

use App\Enums\VerificationPurpose;
use App\Models\VerificationCode;
use App\Services\Auth\VerificationService;
use App\Services\Email\EmailMessage;
use App\Services\Email\EmailSenderInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

it('emails a 6-digit code', function () {
    Mail::fake();
    $this->withoutDefer();

    app(VerificationService::class)->send(VerificationPurpose::PasswordReset, 'jane@example.com', 'email');

    expect(sentVerificationCode('jane@example.com'))->toMatch('/^\d{6}$/');
});

it('stores a keyed hash of the code instead of the code itself', function () {
    Mail::fake();
    $this->withoutDefer();

    app(VerificationService::class)->send(VerificationPurpose::PasswordReset, 'jane@example.com', 'email');

    $code = sentVerificationCode('jane@example.com');
    expect(VerificationCode::sole()->code_hash)->toMatch('/^[0-9a-f]{64}$/');
    $this->assertDatabaseMissing('verification_codes', ['code_hash' => $code]);
});

it('accepts a code only once', function () {
    Mail::fake();
    $this->withoutDefer();
    $verification = app(VerificationService::class);
    $verification->send(VerificationPurpose::PasswordReset, 'jane@example.com', 'email');
    $code = sentVerificationCode('jane@example.com');
    $verification->verify(VerificationPurpose::PasswordReset, 'jane@example.com', $code);

    $verifyAgain = fn () => $verification->verify(VerificationPurpose::PasswordReset, 'jane@example.com', $code);

    expect($verifyAgain)->toThrow(ValidationException::class, 'This code is no longer valid. Please request a new code.');
});

it('does not accept a code sent to a different address', function () {
    Mail::fake();
    $this->withoutDefer();
    $verification = app(VerificationService::class);
    $verification->send(VerificationPurpose::PasswordReset, 'jane@example.com', 'email');
    $verification->send(VerificationPurpose::PasswordReset, 'john@example.com', 'email');

    $verifyForJohn = fn () => $verification->verify(VerificationPurpose::PasswordReset, 'john@example.com', sentVerificationCode('jane@example.com'));

    expect($verifyForJohn)->toThrow(ValidationException::class, 'The code is incorrect. You have 4 attempts left.');
});

it('stores a code without emailing it when it is not to be delivered', function () {
    Mail::fake();
    $this->withoutDefer();

    app(VerificationService::class)->send(VerificationPurpose::PasswordReset, 'nobody@example.com', 'email', deliver: false);

    Mail::assertNothingSent();
    $this->assertDatabaseHas('verification_codes', ['purpose' => 'password_reset', 'email' => 'nobody@example.com']);
});

/**
 * Run the callback and return the validation errors it raised.
 *
 * @return array<string, array<int, string>>
 */
function verificationErrors(Closure $callback): array
{
    try {
        $callback();
    } catch (ValidationException $exception) {
        return $exception->errors();
    }

    return [];
}

/*
 * Phase 2 (Group 1) tests: one describe block per application method.
 * Run only these: php artisan test tests/Feature/Services/Auth/VerificationServiceTest.php --filter="VerificationService::"
 */
describe('VerificationService::send', function () {
    // Expected: only one code is stored, the first code is refused and the newest code
    // is accepted.
    it('replaces an earlier code for the same address, so only the newest one works', function () {
        Mail::fake();
        $this->withoutDefer();
        $verification = app(VerificationService::class);
        $verification->send(VerificationPurpose::PasswordReset, 'jane@example.com', 'email');
        $firstCode = sentVerificationCode('jane@example.com');
        $this->travel(61)->seconds();
        $verification->send(VerificationPurpose::PasswordReset, 'jane@example.com', 'email');
        $secondCode = sentVerificationCode('jane@example.com');

        expect(VerificationCode::count())->toBe(1);
        if ($firstCode !== $secondCode) {
            expect(fn () => $verification->verify(VerificationPurpose::PasswordReset, 'jane@example.com', $firstCode))->toThrow(ValidationException::class);
        }
        $verification->verify(VerificationPurpose::PasswordReset, 'jane@example.com', $secondCode);
        expect(VerificationCode::sole()->used_at)->not->toBeNull();
    });

    // Expected: expires_at is exactly 10 minutes after sending.
    it('makes the code expire ten minutes after it is sent', function () {
        Mail::fake();
        $this->withoutDefer();
        $this->freezeTime();

        app(VerificationService::class)->send(VerificationPurpose::PasswordReset, 'jane@example.com', 'email');

        expect(VerificationCode::sole()->expires_at->toDateTimeString())->toBe(now()->addMinutes(10)->toDateTimeString());
    });
});

describe('VerificationService::verify', function () {
    // Expected: "4 attempts left", "3 attempts left", "2 attempts left", then "1
    // attempt left".
    it('counts down the remaining attempts, using the singular for the last one', function () {
        Mail::fake();
        $this->withoutDefer();
        $verification = app(VerificationService::class);
        $verification->send(VerificationPurpose::PasswordReset, 'jane@example.com', 'email');
        $wrong = differentCode(sentVerificationCode('jane@example.com'));

        $messages = array_map(
            fn (): string => verificationErrors(fn () => $verification->verify(VerificationPurpose::PasswordReset, 'jane@example.com', $wrong))['code'][0],
            range(1, 4),
        );

        expect($messages)->toBe([
            'The code is incorrect. You have 4 attempts left.',
            'The code is incorrect. You have 3 attempts left.',
            'The code is incorrect. You have 2 attempts left.',
            'The code is incorrect. You have 1 attempt left.',
        ]);
    });

    // Expected: "Too many incorrect attempts. Please request a new code." and the
    // attempt counter is 5.
    it('answers the fifth wrong guess with the out-of-attempts message', function () {
        Mail::fake();
        $this->withoutDefer();
        $verification = app(VerificationService::class);
        $verification->send(VerificationPurpose::PasswordReset, 'jane@example.com', 'email');
        $wrong = differentCode(sentVerificationCode('jane@example.com'));

        foreach (range(1, 4) as $guess) {
            verificationErrors(fn () => $verification->verify(VerificationPurpose::PasswordReset, 'jane@example.com', $wrong));
        }

        expect(verificationErrors(fn () => $verification->verify(VerificationPurpose::PasswordReset, 'jane@example.com', $wrong))['code'])
            ->toBe(['Too many incorrect attempts. Please request a new code.'])
            ->and(VerificationCode::sole()->attempts)->toBe(5);
    });
});

describe('VerificationService::reserveSending (private, via send)', function () {
    // Expected: the 6th code within the hour is refused: "Please try again in 55
    // minutes."
    it('allows five codes an hour per address and refuses the sixth, saying how long to wait', function () {
        Mail::fake();
        $this->withoutDefer();
        $this->freezeTime();
        $verification = app(VerificationService::class);

        foreach (range(1, 5) as $request) {
            $verification->send(VerificationPurpose::PasswordReset, 'jane@example.com', 'email');
            $this->travel(61)->seconds();
        }

        expect(verificationErrors(fn () => $verification->send(VerificationPurpose::PasswordReset, 'jane@example.com', 'email')))
            ->toBe(['email' => ['Too many codes have been requested. Please try again in 55 minutes.']]);
    });

    // Expected: the same address must wait 60 seconds (error on "resend"); a different
    // address is not delayed.
    it('applies the one-minute wait per address, on the form field it is given', function () {
        Mail::fake();
        $this->withoutDefer();
        $this->freezeTime();
        $verification = app(VerificationService::class);
        $verification->send(VerificationPurpose::PasswordReset, 'jane@example.com', 'email');

        $sameAddress = verificationErrors(fn () => $verification->send(VerificationPurpose::PasswordReset, 'jane@example.com', 'resend'));
        $otherAddress = verificationErrors(fn () => $verification->send(VerificationPurpose::PasswordReset, 'john@example.com', 'resend'));

        expect($sameAddress)->toBe(['resend' => ['Please wait 60 seconds before requesting another code.']])
            ->and($otherAddress)->toBe([]);
    });
});

describe('VerificationService::generateCode (private)', function () {
    // Expected: 20 addresses each receive a 6-digit code, and the codes are not all the
    // same.
    it('emails every address its own six-digit code', function () {
        Mail::fake();
        $this->withoutDefer();
        $emails = array_map(fn (int $number): string => "person{$number}@example.com", range(1, 20));

        foreach ($emails as $email) {
            app(VerificationService::class)->send(VerificationPurpose::PasswordReset, $email, 'email');
        }

        $codes = array_map(fn (string $email): string => sentVerificationCode($email), $emails);
        expect($codes)->each->toMatch('/^\d{6}$/')
            ->and(count(array_unique($codes)))->toBeGreaterThan(1);
    });

    // Expected: 1000 generated codes all have exactly 6 digits, and some start with 0.
    it('pads small numbers with leading zeros, so every code has exactly six digits (checked by reflection)', function () {
        $generateCode = new ReflectionMethod(VerificationService::class, 'generateCode');
        $service = app(VerificationService::class);

        $codes = array_map(fn (): string => $generateCode->invoke($service), range(1, 1000));

        expect($codes)->each->toMatch('/^\d{6}$/')
            ->and(array_filter($codes, fn (string $code): bool => $code[0] === '0'))->not->toBeEmpty();
    });
});

describe('VerificationService::hash (private, via send and verify)', function () {
    // Expected: the stored hash equals hash_hmac("sha256", code, APP_KEY).
    it('stores an HMAC-SHA256 of the code keyed with the application key', function () {
        Mail::fake();
        $this->withoutDefer();

        app(VerificationService::class)->send(VerificationPurpose::PasswordReset, 'jane@example.com', 'email');

        expect(VerificationCode::sole()->code_hash)
            ->toBe(hash_hmac('sha256', sentVerificationCode('jane@example.com'), (string) config('app.key')));
    });

    // Expected: the correct code is refused as incorrect after APP_KEY changes.
    it('stops accepting a stored code once the application key changes', function () {
        Mail::fake();
        $this->withoutDefer();
        $verification = app(VerificationService::class);
        $verification->send(VerificationPurpose::PasswordReset, 'jane@example.com', 'email');
        $code = sentVerificationCode('jane@example.com');

        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);

        expect(verificationErrors(fn () => $verification->verify(VerificationPurpose::PasswordReset, 'jane@example.com', $code))['code'][0])
            ->toBe('The code is incorrect. You have 4 attempts left.');
    });
});

describe('VerificationService::message (private, via send)', function () {
    // Expected: the email goes to the address, with subject "Your … password reset
    // code", a 6-digit code, the 10-minute lifetime and a never-share warning.
    it('writes the password reset email to the requested address, with the code, its lifetime and a warning', function () {
        $this->withoutDefer();
        $sent = null;
        $this->mock(EmailSenderInterface::class, function ($mock) use (&$sent): void {
            $mock->shouldReceive('send')->once()
                ->andReturnUsing(function (EmailMessage $message) use (&$sent): void {
                    $sent = $message;
                });
        });

        app(VerificationService::class)->send(VerificationPurpose::PasswordReset, 'jane@example.com', 'email');

        expect($sent->to)->toBe('jane@example.com')
            ->and($sent->subject)->toBe('Your '.config('site.name').' password reset code')
            ->and($sent->heading)->toBe('Reset your password')
            ->and($sent->code)->toMatch('/^\d{6}$/')
            ->and($sent->outroLines)->toContain('The code expires in 10 minutes and can only be used once.')
            ->and($sent->outroLines)->toContain('Never share this code. The '.config('site.name').' team will never ask you for it.');
    });

    // Expected: the subject does not contain the code.
    it('never puts the code in the subject line, where mail previews would show it', function () {
        $this->withoutDefer();
        $sent = null;
        $this->mock(EmailSenderInterface::class, function ($mock) use (&$sent): void {
            $mock->shouldReceive('send')->once()
                ->andReturnUsing(function (EmailMessage $message) use (&$sent): void {
                    $sent = $message;
                });
        });

        app(VerificationService::class)->send(VerificationPurpose::PasswordReset, 'jane@example.com', 'email');

        expect($sent->subject)->not->toContain((string) $sent->code);
    });
});

describe('VerificationService::reject (private, via verify)', function () {
    // Expected: the error {"code": "This code is no longer valid. Please request a new
    // code."}.
    it('reports a missing code on the code field only', function () {
        $errors = verificationErrors(fn () => app(VerificationService::class)->verify(VerificationPurpose::PasswordReset, 'nobody@example.com', '123456'));

        expect($errors)->toBe(['code' => ['This code is no longer valid. Please request a new code.']]);
    });

    // Expected: the error "This code has expired…" and the attempt counter stays at 0.
    it('reports an expired code on the code field without counting an attempt', function () {
        Mail::fake();
        $this->withoutDefer();
        $verification = app(VerificationService::class);
        $verification->send(VerificationPurpose::PasswordReset, 'jane@example.com', 'email');
        $code = sentVerificationCode('jane@example.com');
        $this->travel(11)->minutes();

        $errors = verificationErrors(fn () => $verification->verify(VerificationPurpose::PasswordReset, 'jane@example.com', $code));

        expect($errors)->toBe(['code' => ['This code has expired. Please request a new code.']])
            ->and(VerificationCode::sole()->attempts)->toBe(0);
    });
});
