<?php

/*
 * Tests for App\Enums\Department: the name shown for each employee department
 * (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Unit/Enums/DepartmentTest.php
 */

use App\Enums\Department;

describe('Department::label', function () {
    // Expected: each department has its full display name, e.g. mep → "MEP Engineering".
    it('names every department for display', function (Department $department, string $label) {
        expect($department->label())->toBe($label);
    })->with([
        [Department::Architecture, 'Architecture'],
        [Department::StructuralEngineering, 'Structural Engineering'],
        [Department::CivilEngineering, 'Civil Engineering'],
        [Department::Mep, 'MEP Engineering'],
        [Department::InteriorDesign, 'Interior Design'],
        [Department::ProjectManagement, 'Project Management'],
        [Department::Construction, 'Construction'],
        [Department::Administration, 'Administration'],
    ]);

    // Expected: 8 departments give 8 different, non-empty names, so the department filter
    // never shows two options with the same text.
    it('gives every department a different, non-empty name', function () {
        $labels = array_map(fn (Department $department): string => $department->label(), Department::cases());

        expect($labels)->toHaveCount(8)
            ->and(array_unique($labels))->toHaveCount(8)
            ->and(array_filter($labels, fn (string $label): bool => trim($label) === ''))->toBeEmpty();
    });
});
