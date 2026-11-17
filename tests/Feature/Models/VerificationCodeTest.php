<?php

/*
 * Tests for App\Models\VerificationCode: whether an emailed reset code has expired.
 *
 * Run: php artisan test tests/Feature/Models/VerificationCodeTest.php
 */

use App\Models\VerificationCode;

describe('VerificationCode::isExpired', function () {
    // Expected: true for a code whose expiry time was one second ago.
    it('is true once the expiry time has passed', function () {
        expect((new VerificationCode)->forceFill(['expires_at' => now()->subSecond()])->isExpired())->toBeTrue();
    });

    // Expected: false for a code that is valid for another 10 minutes.
    it('is false while the code is still valid', function () {
        expect((new VerificationCode)->forceFill(['expires_at' => now()->addMinutes(10)])->isExpired())->toBeFalse();
    });
});
