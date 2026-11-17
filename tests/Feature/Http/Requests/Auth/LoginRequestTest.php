<?php

/*
 * Tests for App\Http\Requests\Auth\LoginRequest: the staff sign-in form.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Auth/LoginRequestTest.php
 */

use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

describe('LoginRequest::prepareForValidation (protected)', function () {
    // Expected: "remember me" is switched off even when the form sends remember=1.
    it('always switches "remember me" off', function () {
        $result = $this->submitFormRequest(LoginRequest::class, ['email' => 'jane@example.com', 'password' => 'secret', 'remember' => '1']);

        expect($result->request->boolean('remember'))->toBeFalse();
    });

    // Expected: remember is false when the form does not send it at all.
    it('adds remember=false when the form leaves it out', function () {
        $result = $this->submitFormRequest(LoginRequest::class, ['email' => 'jane@example.com', 'password' => 'secret']);

        expect($result->request->input('remember'))->toBeFalse();
    });
});

describe('LoginRequest::rules', function () {
    // Expected: a valid email address and a password pass.
    it('accepts an email address and a password', function () {
        $result = $this->submitFormRequest(LoginRequest::class, ['email' => 'jane@example.com', 'password' => 'secret']);

        expect($result->passed())->toBeTrue();
    });

    // Expected: an email over 255 characters and a password over 255 characters are refused.
    it('refuses an email address or password longer than 255 characters', function () {
        $result = $this->submitFormRequest(LoginRequest::class, [
            'email' => str_repeat('a', 250).'@example.com',
            'password' => str_repeat('p', 256),
        ]);

        expect($result->errors)->toHaveKeys(['email', 'password']);
    });
});

describe('LoginRequest::messages', function () {
    // Expected: "Enter your email address." and "Enter your password." for an empty form.
    it('asks for the email address and password when they are missing', function () {
        $result = $this->submitFormRequest(LoginRequest::class, []);

        expect($result->error('email'))->toBe('Enter your email address.')
            ->and($result->error('password'))->toBe('Enter your password.');
    });

    // Expected: "Enter a valid email address." when the email has no @.
    it('asks for a valid email address', function () {
        $result = $this->submitFormRequest(LoginRequest::class, ['email' => 'jane.example.com', 'password' => 'secret']);

        expect($result->error('email'))->toBe('Enter a valid email address.');
    });
});
