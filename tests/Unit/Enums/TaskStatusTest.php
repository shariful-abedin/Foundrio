<?php

/*
 * Tests for App\Enums\TaskStatus: the task workflow rules (which status changes each
 * role may make).
 *
 * Run: php artisan test tests/Unit/Enums/TaskStatusTest.php
 */

use App\Enums\TaskStatus;
use App\Enums\UserRole;

describe('TaskStatus::allowedTransitionsFor', function () {
    // Expected: from Pending, super admins and admins may choose In Progress,
    // Completed, Revision Required or Approved.
    it('lets administrators move a task to any other status', function (UserRole $role) {
        expect(TaskStatus::Pending->allowedTransitionsFor($role))
            ->toBe([TaskStatus::InProgress, TaskStatus::Completed, TaskStatus::RevisionRequired, TaskStatus::Approved]);
    })->with([UserRole::SuperAdmin, UserRole::Admin]);

    // Expected: from In Progress, an employee may choose only Pending or Completed.
    it('limits employees to pending, in progress and completed, never the current status', function () {
        expect(TaskStatus::InProgress->allowedTransitionsFor(UserRole::Employee))
            ->toBe([TaskStatus::Pending, TaskStatus::Completed]);
    });

    // Expected: an employee has no choices at all on an Approved task.
    it('locks an approved task for employees', function () {
        expect(TaskStatus::Approved->allowedTransitionsFor(UserRole::Employee))->toBe([]);
    });

    // Expected: the retired User role has no choices for any status.
    it('gives the retired User role no transitions at all', function (TaskStatus $status) {
        expect($status->allowedTransitionsFor(UserRole::User))->toBe([]);
    })->with(TaskStatus::cases());
});

describe('TaskStatus::canTransitionTo', function () {
    // Expected: true: In Progress → Completed is allowed for an employee.
    it('allows an employee to complete a task in progress', function () {
        expect(TaskStatus::InProgress->canTransitionTo(TaskStatus::Completed, UserRole::Employee))->toBeTrue();
    });

    // Expected: false: an employee cannot move Completed work to Approved or Revision
    // Required.
    it('stops an employee from approving work or requesting a revision', function (TaskStatus $target) {
        expect(TaskStatus::Completed->canTransitionTo($target, UserRole::Employee))->toBeFalse();
    })->with([TaskStatus::Approved, TaskStatus::RevisionRequired]);

    // Expected: true: Completed → Approved is allowed for an admin.
    it('allows an administrator to approve completed work', function () {
        expect(TaskStatus::Completed->canTransitionTo(TaskStatus::Approved, UserRole::Admin))->toBeTrue();
    });

    // Expected: false for Pending → Pending, whatever the role.
    it('never treats staying on the same status as a transition', function (UserRole $role) {
        expect(TaskStatus::Pending->canTransitionTo(TaskStatus::Pending, $role))->toBeFalse();
    })->with([UserRole::SuperAdmin, UserRole::Admin, UserRole::Employee]);
});

describe('TaskStatus::isOpen', function () {
    // Expected: true for Pending, In Progress and Revision Required.
    it('counts pending, in progress and revision required as open work', function (TaskStatus $status) {
        expect($status->isOpen())->toBeTrue();
    })->with([TaskStatus::Pending, TaskStatus::InProgress, TaskStatus::RevisionRequired]);

    // Expected: false for Completed and Approved.
    it('does not count finished work as open', function (TaskStatus $status) {
        expect($status->isOpen())->toBeFalse();
    })->with([TaskStatus::Completed, TaskStatus::Approved]);
});

describe('TaskStatus::isDone', function () {
    // Expected: true for Completed and Approved.
    it('counts completed and approved tasks as done', function (TaskStatus $status) {
        expect($status->isDone())->toBeTrue();
    })->with([TaskStatus::Completed, TaskStatus::Approved]);

    // Expected: false for Pending, In Progress and Revision Required.
    it('does not count open work as done', function (TaskStatus $status) {
        expect($status->isDone())->toBeFalse();
    })->with([TaskStatus::Pending, TaskStatus::InProgress, TaskStatus::RevisionRequired]);

    // Expected: every status is either open or done, never both and never neither.
    it('classifies every status as exactly one of open or done', function (TaskStatus $status) {
        expect($status->isOpen() xor $status->isDone())->toBeTrue();
    })->with(TaskStatus::cases());
});
