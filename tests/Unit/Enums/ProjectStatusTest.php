<?php

/*
 * Tests for App\Enums\ProjectStatus: which project statuses count as "ongoing".
 *
 * Run: php artisan test tests/Unit/Enums/ProjectStatusTest.php
 */

use App\Enums\ProjectStatus;

describe('ProjectStatus::isOngoing', function () {
    // Expected: true for In Design and Under Construction.
    it('treats projects in design or under construction as ongoing', function (ProjectStatus $status) {
        expect($status->isOngoing())->toBeTrue();
    })->with([ProjectStatus::InDesign, ProjectStatus::UnderConstruction]);

    // Expected: false for Pending and Completed.
    it('does not treat pending or completed projects as ongoing', function (ProjectStatus $status) {
        expect($status->isOngoing())->toBeFalse();
    })->with([ProjectStatus::Pending, ProjectStatus::Completed]);

    // Expected: for every status, isOngoing() matches ProjectStatus::ongoingStatuses().
    it('agrees with the list of ongoing statuses used by queries', function (ProjectStatus $status) {
        expect($status->isOngoing())->toBe(in_array($status, ProjectStatus::ongoingStatuses(), true));
    })->with(ProjectStatus::cases());
});
