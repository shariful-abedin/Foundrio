<?php

/*
 * Tests for App\Enums\SubmissionStatus: the name and badge colour of each
 * review status of a work submission (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Unit/Enums/SubmissionStatusTest.php
 */

use App\Enums\SubmissionStatus;

describe('SubmissionStatus::label', function () {
    // Expected: Pending → "Awaiting Review", Approved → "Approved",
    // Revision Requested → "Revision Requested".
    it('names every review status for display', function (SubmissionStatus $status, string $label) {
        expect($status->label())->toBe($label);
    })->with([
        [SubmissionStatus::Pending, 'Awaiting Review'],
        [SubmissionStatus::Approved, 'Approved'],
        [SubmissionStatus::RevisionRequested, 'Revision Requested'],
    ]);

    // Expected: the stored value "pending" reads back as "Awaiting Review" (not "Pending"),
    // and "revision_requested" as "Revision Requested".
    it('reads stored values back as the reviewer-facing wording', function () {
        expect(SubmissionStatus::from('pending')->label())->toBe('Awaiting Review')
            ->and(SubmissionStatus::from('revision_requested')->label())->toBe('Revision Requested');
    });
});

describe('SubmissionStatus::tone', function () {
    // Expected: Pending → warning, Approved → success, Revision Requested → danger.
    it('gives every review status its badge colour', function (SubmissionStatus $status, string $tone) {
        expect($status->tone())->toBe($tone);
    })->with([
        [SubmissionStatus::Pending, 'warning'],
        [SubmissionStatus::Approved, 'success'],
        [SubmissionStatus::RevisionRequested, 'danger'],
    ]);

    // Expected: every tone is one the status badge supports, and the three statuses use three
    // different tones.
    it('uses only tones the status badge supports, one per status', function () {
        $badgeTones = ['info', 'neutral', 'progress', 'success', 'warning', 'danger', 'accent'];
        $tones = array_map(fn (SubmissionStatus $status): string => $status->tone(), SubmissionStatus::cases());

        foreach ($tones as $tone) {
            expect($tone)->toBeIn($badgeTones);
        }

        expect(array_unique($tones))->toHaveCount(3);
    });
});
