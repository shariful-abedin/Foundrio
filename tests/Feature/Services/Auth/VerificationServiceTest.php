<?php

use App\Enums\VerificationPurpose;
use App\Models\VerificationCode;
use App\Services\Auth\VerificationService;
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
