<?php

/*
 * Tests for App\Enums\InquiryStatus: the name and badge colour of each inquiry
 * follow-up status (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Unit/Enums/InquiryStatusTest.php
 */

use App\Enums\InquiryStatus;

describe('InquiryStatus::label', function () {
    // Expected: New → "New", Reviewed → "Reviewed", In progress → "In progress", Completed → "Completed".
    it('names every inquiry status for display', function (InquiryStatus $status, string $label) {
        expect($status->label())->toBe($label);
    })->with([
        [InquiryStatus::New, 'New'],
        [InquiryStatus::Reviewed, 'Reviewed'],
        [InquiryStatus::InProgress, 'In progress'],
        [InquiryStatus::Completed, 'Completed'],
    ]);

    // Expected: the value stored in the database ("in_progress") reads back as "In progress",
    // not the raw value with an underscore.
    it('turns the stored value into readable words', function () {
        expect(InquiryStatus::from('in_progress')->label())->toBe('In progress')
            ->and(InquiryStatus::from('in_progress')->label())->not->toContain('_');
    });
});

describe('InquiryStatus::tone', function () {
    // Expected: New → info, Reviewed → neutral, In progress → progress, Completed → success.
    it('gives every inquiry status its badge colour', function (InquiryStatus $status, string $tone) {
        expect($status->tone())->toBe($tone);
    })->with([
        [InquiryStatus::New, 'info'],
        [InquiryStatus::Reviewed, 'neutral'],
        [InquiryStatus::InProgress, 'progress'],
        [InquiryStatus::Completed, 'success'],
    ]);

    // Expected: every tone is one of the seven tones the status badge can colour, and the four
    // statuses use four different tones, so they can be told apart at a glance.
    it('uses only tones the status badge supports, one per status', function () {
        $badgeTones = ['info', 'neutral', 'progress', 'success', 'warning', 'danger', 'accent'];
        $tones = array_map(fn (InquiryStatus $status): string => $status->tone(), InquiryStatus::cases());

        foreach ($tones as $tone) {
            expect($tone)->toBeIn($badgeTones);
        }

        expect(array_unique($tones))->toHaveCount(4);
    });
});
