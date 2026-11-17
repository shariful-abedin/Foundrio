<?php

/*
 * Tests for App\Models\Task: task reference and whether a task is overdue.
 *
 * Run: php artisan test tests/Feature/Models/TaskTest.php
 */

use App\Enums\TaskStatus;
use App\Models\Task;

describe('Task::reference', function () {
    // Expected: id 5 → "T-0005", 35 → "T-0035", 9999 → "T-9999".
    it('pads the id to four digits after the T- prefix', function (int $id, string $reference) {
        expect((new Task)->forceFill(['id' => $id])->reference())->toBe($reference);
    })->with([[5, 'T-0005'], [35, 'T-0035'], [9999, 'T-9999']]);

    // Expected: id 10001 → "T-10001".
    it('keeps every digit of an id longer than four digits', function () {
        expect((new Task)->forceFill(['id' => 10001])->reference())->toBe('T-10001');
    });
});

describe('Task::isOverdue', function () {
    // Expected: true for Pending, In Progress and Revision Required tasks past their
    // deadline.
    it('is true for open work whose deadline has passed', function (TaskStatus $status) {
        $task = (new Task)->forceFill(['status' => $status, 'deadline' => now()->subMinute()]);

        expect($task->isOverdue())->toBeTrue();
    })->with([TaskStatus::Pending, TaskStatus::InProgress, TaskStatus::RevisionRequired]);

    // Expected: false for Completed and Approved tasks, even a week late.
    it('is false for finished work, however late', function (TaskStatus $status) {
        $task = (new Task)->forceFill(['status' => $status, 'deadline' => now()->subWeek()]);

        expect($task->isOverdue())->toBeFalse();
    })->with([TaskStatus::Completed, TaskStatus::Approved]);

    // Expected: returns false.
    it('is false for open work that is still before its deadline', function () {
        $task = (new Task)->forceFill(['status' => TaskStatus::InProgress, 'deadline' => now()->addMinute()]);

        expect($task->isOverdue())->toBeFalse();
    });
});
