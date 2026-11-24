<?php

/*
 * Tests for App\Enums\ProjectCategory: the name shown for each project
 * category (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Unit/Enums/ProjectCategoryTest.php
 */

use App\Enums\ProjectCategory;

describe('ProjectCategory::label', function () {
    // Expected: each category has its display name, e.g. interior → "Interior Design".
    it('names every project category for display', function (ProjectCategory $category, string $label) {
        expect($category->label())->toBe($label);
    })->with([
        [ProjectCategory::Commercial, 'Commercial'],
        [ProjectCategory::Residential, 'Residential'],
        [ProjectCategory::Industrial, 'Industrial'],
        [ProjectCategory::Infrastructure, 'Infrastructure'],
        [ProjectCategory::Hospitality, 'Hospitality'],
        [ProjectCategory::Institutional, 'Institutional'],
        [ProjectCategory::Interior, 'Interior Design'],
        [ProjectCategory::Renovation, 'Renovation'],
    ]);

    // Expected: 8 categories give 8 different, non-empty names.
    it('gives every category a different, non-empty name', function () {
        $labels = array_map(fn (ProjectCategory $category): string => $category->label(), ProjectCategory::cases());

        expect($labels)->toHaveCount(8)
            ->and(array_unique($labels))->toHaveCount(8)
            ->and(array_filter($labels, fn (string $label): bool => trim($label) === ''))->toBeEmpty();
    });
});
