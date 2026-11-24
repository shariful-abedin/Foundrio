<?php

/*
 * Tests for App\Models\VerificationCode: which old password-reset codes are deleted by
 * the daily clean-up (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Models/VerificationCodePrunableTest.php
 */

use App\Enums\VerificationPurpose;
use App\Models\VerificationCode;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('VerificationCode::prunable', function () {
    // Expected: only the code that expired more than a day ago is selected; a code that
    // expired an hour ago and a code still valid are kept.
    it('selects only codes that expired more than a day ago', function () {
        $old = verificationCodeExpiringAt(now()->subDays(2));
        verificationCodeExpiringAt(now()->subHour());
        verificationCodeExpiringAt(now()->addMinutes(10));

        expect((new VerificationCode)->prunable()->pluck('id')->all())->toBe([$old->id]);
    });

    // Expected: a code that expired exactly one day ago is kept; one second earlier it is
    // selected.
    it('keeps a code until a full day has passed since it expired', function () {
        $this->freezeSecond();
        $justOverADay = verificationCodeExpiringAt(now()->subDay()->subSecond());
        verificationCodeExpiringAt(now()->subDay());

        expect((new VerificationCode)->prunable()->pluck('id')->all())->toBe([$justOverADay->id]);
    });

    // Expected: running the prune deletes the 2 old codes and leaves the recent one.
    it('lets the prune delete the old codes and keep the recent ones', function () {
        verificationCodeExpiringAt(now()->subDays(3));
        verificationCodeExpiringAt(now()->subDays(2));
        $recent = verificationCodeExpiringAt(now()->subMinutes(5));

        $deleted = (new VerificationCode)->pruneAll();

        expect($deleted)->toBe(2)
            ->and(VerificationCode::query()->pluck('id')->all())->toBe([$recent->id]);
    });
});

function verificationCodeExpiringAt(DateTimeInterface $expiresAt): VerificationCode
{
    return VerificationCode::create([
        'purpose' => VerificationPurpose::PasswordReset,
        'email' => fake()->unique()->safeEmail(),
        'code_hash' => hash('sha256', (string) fake()->randomNumber(6)),
        'expires_at' => $expiresAt,
    ]);
}
