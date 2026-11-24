<?php

/*
 * Tests for App\Enums\ProjectStatus: the name and badge colour of each project
 * status, and the list of ongoing statuses (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Unit/Enums/ProjectStatusMappingTest.php
 */

use App\Enums\ProjectStatus;

describe('ProjectStatus::label', function () {
    // Expected: Pending → "Pending", In Design → "In Design", Under Construction → "Under Construction",
    // Completed → "Completed".
    it('names every project status for display', function (ProjectStatus $status, string $label) {
        expect($status->label())->toBe($label);
    })->with([
        [ProjectStatus::Pending, 'Pending'],
        [ProjectStatus::InDesign, 'In Design'],
        [ProjectStatus::UnderConstruction, 'Under Construction'],
        [ProjectStatus::Completed, 'Completed'],
    ]);

    // Expected: the stored value "under_construction" reads back as "Under Construction".
    it('turns the stored value into readable words', function () {
        expect(ProjectStatus::from('under_construction')->label())->toBe('Under Construction');
    });
});

describe('ProjectStatus::tone', function () {
    // Expected: Pending → neutral, In Design → info, Under Construction → progress, Completed → success.
    it('gives every project status its badge colour', function (ProjectStatus $status, string $tone) {
        expect($status->tone())->toBe($tone);
    })->with([
        [ProjectStatus::Pending, 'neutral'],
        [ProjectStatus::InDesign, 'info'],
        [ProjectStatus::UnderConstruction, 'progress'],
        [ProjectStatus::Completed, 'success'],
    ]);

    // Expected: every tone is one the status badge supports, and the four statuses use four
    // different tones.
    it('uses only tones the status badge supports, one per status', function () {
        $badgeTones = ['info', 'neutral', 'progress', 'success', 'warning', 'danger', 'accent'];
        $tones = array_map(fn (ProjectStatus $status): string => $status->tone(), ProjectStatus::cases());

        foreach ($tones as $tone) {
            expect($tone)->toBeIn($badgeTones);
        }

        expect(array_unique($tones))->toHaveCount(4);
    });
});

describe('ProjectStatus::ongoingStatuses', function () {
    // Expected: exactly [In Design, Under Construction], in that order.
    it('lists the design and construction phases as ongoing', function () {
        expect(ProjectStatus::ongoingStatuses())->toBe([ProjectStatus::InDesign, ProjectStatus::UnderConstruction]);
    });

    // Expected: Pending (not started) and Completed (finished) are not in the list.
    it('leaves out projects that have not started or are finished', function () {
        expect(ProjectStatus::ongoingStatuses())
            ->not->toContain(ProjectStatus::Pending)
            ->not->toContain(ProjectStatus::Completed);
    });
});
