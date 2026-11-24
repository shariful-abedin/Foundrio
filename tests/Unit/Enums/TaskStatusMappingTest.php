<?php

/*
 * Tests for App\Enums\TaskStatus: the name and badge colour of each task
 * status, and the lists of open and done statuses (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Unit/Enums/TaskStatusMappingTest.php
 */

use App\Enums\TaskStatus;

describe('TaskStatus::label', function () {
    // Expected: Pending → "Pending", In Progress → "In Progress", Completed → "Completed",
    // Revision Required → "Revision Required", Approved → "Approved".
    it('names every task status for display', function (TaskStatus $status, string $label) {
        expect($status->label())->toBe($label);
    })->with([
        [TaskStatus::Pending, 'Pending'],
        [TaskStatus::InProgress, 'In Progress'],
        [TaskStatus::Completed, 'Completed'],
        [TaskStatus::RevisionRequired, 'Revision Required'],
        [TaskStatus::Approved, 'Approved'],
    ]);

    // Expected: the stored value "revision_required" reads back as "Revision Required".
    it('turns the stored value into readable words', function () {
        expect(TaskStatus::from('revision_required')->label())->toBe('Revision Required');
    });
});

describe('TaskStatus::tone', function () {
    // Expected: Pending → neutral, In Progress → progress, Completed → success,
    // Revision Required → danger, Approved → accent.
    it('gives every task status its badge colour', function (TaskStatus $status, string $tone) {
        expect($status->tone())->toBe($tone);
    })->with([
        [TaskStatus::Pending, 'neutral'],
        [TaskStatus::InProgress, 'progress'],
        [TaskStatus::Completed, 'success'],
        [TaskStatus::RevisionRequired, 'danger'],
        [TaskStatus::Approved, 'accent'],
    ]);

    // Expected: every tone is one the status badge supports, and the five statuses use five
    // different tones.
    it('uses only tones the status badge supports, one per status', function () {
        $badgeTones = ['info', 'neutral', 'progress', 'success', 'warning', 'danger', 'accent'];
        $tones = array_map(fn (TaskStatus $status): string => $status->tone(), TaskStatus::cases());

        foreach ($tones as $tone) {
            expect($tone)->toBeIn($badgeTones);
        }

        expect(array_unique($tones))->toHaveCount(5);
    });
});

describe('TaskStatus::openStatuses', function () {
    // Expected: exactly [Pending, In Progress, Revision Required], in that order.
    it('lists pending, in-progress and sent-back work as open', function () {
        expect(TaskStatus::openStatuses())->toBe([TaskStatus::Pending, TaskStatus::InProgress, TaskStatus::RevisionRequired]);
    });

    // Expected: Completed and Approved are not in the open list.
    it('leaves finished work out of the open list', function () {
        expect(TaskStatus::openStatuses())
            ->not->toContain(TaskStatus::Completed)
            ->not->toContain(TaskStatus::Approved);
    });
});

describe('TaskStatus::doneStatuses', function () {
    // Expected: exactly [Completed, Approved], in that order.
    it('lists completed and approved work as done', function () {
        expect(TaskStatus::doneStatuses())->toBe([TaskStatus::Completed, TaskStatus::Approved]);
    });

    // Expected: the done and open lists share no status, and together they hold all five
    // statuses, so every task is counted exactly once on the dashboards.
    it('never overlaps the open list and together they cover every status', function () {
        $done = TaskStatus::doneStatuses();
        $open = TaskStatus::openStatuses();

        expect(array_intersect(
            array_map(fn (TaskStatus $status): string => $status->value, $done),
            array_map(fn (TaskStatus $status): string => $status->value, $open),
        ))->toBeEmpty()
            ->and(count($done) + count($open))->toBe(count(TaskStatus::cases()));
    });
});
