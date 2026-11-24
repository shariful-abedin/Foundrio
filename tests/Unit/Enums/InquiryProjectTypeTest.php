<?php

/*
 * Tests for App\Enums\InquiryProjectType: the project types a client can choose
 * on the project inquiry form (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Unit/Enums/InquiryProjectTypeTest.php
 */

use App\Enums\InquiryProjectType;

describe('InquiryProjectType::label', function () {
    // Expected: each type has its display name, e.g. commercial → "Commercial Project".
    it('names every project type for display', function (InquiryProjectType $type, string $label) {
        expect($type->label())->toBe($label);
    })->with([
        [InquiryProjectType::Architecture, 'Architecture'],
        [InquiryProjectType::InteriorDesign, 'Interior Design'],
        [InquiryProjectType::Construction, 'Construction'],
        [InquiryProjectType::Renovation, 'Renovation'],
        [InquiryProjectType::Commercial, 'Commercial Project'],
        [InquiryProjectType::Residential, 'Residential Project'],
        [InquiryProjectType::Other, 'Other'],
    ]);

    // Expected: 7 project types give 7 different names, and the value stored in the database
    // ("interior_design") reads back as "Interior Design".
    it('gives every type a different name and reads stored values back correctly', function () {
        $labels = array_map(fn (InquiryProjectType $type): string => $type->label(), InquiryProjectType::cases());

        expect(array_unique($labels))->toHaveCount(7)
            ->and(InquiryProjectType::from('interior_design')->label())->toBe('Interior Design');
    });
});
