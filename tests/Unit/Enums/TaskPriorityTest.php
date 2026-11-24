<?php

/*
 * Tests for App\Enums\TaskPriority: the name, badge colour and sorting weight
 * of each task priority (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Unit/Enums/TaskPriorityTest.php
 */

use App\Enums\TaskPriority;

describe('TaskPriority::label', function () {
    // Expected: Low → "Low", Medium → "Medium", High → "High", Urgent → "Urgent".
    it('names every priority for display', function (TaskPriority $priority, string $label) {
        expect($priority->label())->toBe($label);
    })->with([
        [TaskPriority::Low, 'Low'],
        [TaskPriority::Medium, 'Medium'],
        [TaskPriority::High, 'High'],
        [TaskPriority::Urgent, 'Urgent'],
    ]);

    // Expected: a task saved by an earlier version with the value "critical" still reads back as
    // "Urgent".
    it('shows older "critical" tasks as Urgent', function () {
        expect(TaskPriority::from('critical'))->toBe(TaskPriority::Urgent)
            ->and(TaskPriority::from('critical')->label())->toBe('Urgent');
    });
});

describe('TaskPriority::tone', function () {
    // Expected: Low → neutral, Medium → info, High → warning, Urgent → danger.
    it('gives every priority its badge colour', function (TaskPriority $priority, string $tone) {
        expect($priority->tone())->toBe($tone);
    })->with([
        [TaskPriority::Low, 'neutral'],
        [TaskPriority::Medium, 'info'],
        [TaskPriority::High, 'warning'],
        [TaskPriority::Urgent, 'danger'],
    ]);

    // Expected: every tone is one the status badge supports, and the four priorities use four
    // different tones.
    it('uses only tones the status badge supports, one per priority', function () {
        $badgeTones = ['info', 'neutral', 'progress', 'success', 'warning', 'danger', 'accent'];
        $tones = array_map(fn (TaskPriority $priority): string => $priority->tone(), TaskPriority::cases());

        foreach ($tones as $tone) {
            expect($tone)->toBeIn($badgeTones);
        }

        expect(array_unique($tones))->toHaveCount(4);
    });
});

describe('TaskPriority::weight', function () {
    // Expected: Low → 1, Medium → 2, High → 3, Urgent → 4.
    it('gives every priority its numeric weight', function (TaskPriority $priority, int $weight) {
        expect($priority->weight())->toBe($weight);
    })->with([
        [TaskPriority::Low, 1],
        [TaskPriority::Medium, 2],
        [TaskPriority::High, 3],
        [TaskPriority::Urgent, 4],
    ]);

    // Expected: sorting shuffled priorities by weight, highest first, gives Urgent, High, Medium,
    // Low.
    it('sorts priorities from most to least urgent', function () {
        $priorities = [TaskPriority::Medium, TaskPriority::Urgent, TaskPriority::Low, TaskPriority::High];

        usort($priorities, fn (TaskPriority $a, TaskPriority $b): int => $b->weight() <=> $a->weight());

        expect($priorities)->toBe([TaskPriority::Urgent, TaskPriority::High, TaskPriority::Medium, TaskPriority::Low]);
    });
});
