<?php

/*
 * Tests for App\Enums\Concerns\HasOptions: turning an enum into the value => label list
 * used by drop-down menus.
 *
 * Run: php artisan test tests/Unit/Enums/HasOptionsTest.php
 */

use App\Enums\Department;
use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;

describe('HasOptions::options', function () {
    // Expected: ProjectStatus gives pending, in_design, under_construction, completed,
    // with readable labels, in that order.
    it('maps each case value to its label, in declaration order', function () {
        expect(ProjectStatus::options())->toBe([
            'pending' => 'Pending',
            'in_design' => 'In Design',
            'under_construction' => 'Under Construction',
            'completed' => 'Completed',
        ]);
    });

    // Expected: Department, TaskPriority and ProjectStatus each give exactly one option
    // per case, labelled with that case's label.
    it('offers one option per case for every enum that uses it', function (string $enum) {
        $options = $enum::options();

        expect($options)->toHaveCount(count($enum::cases()));
        foreach ($enum::cases() as $case) {
            expect($options[$case->value])->toBe($case->label());
        }
    })->with([Department::class, TaskPriority::class, ProjectStatus::class]);
});
