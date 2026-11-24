<?php

/*
 * Tests for App\Enums\InquiryBudget: the budget ranges offered on the project
 * inquiry form (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Unit/Enums/InquiryBudgetTest.php
 */

use App\Enums\InquiryBudget;

describe('InquiryBudget::label', function () {
    // Expected: each range reads in Bangladeshi taka, e.g. 10_to_50_lakh → "BDT 10 lakh – 50 lakh",
    // and undecided → "Not sure yet".
    it('describes every budget range in taka', function (InquiryBudget $budget, string $label) {
        expect($budget->label())->toBe($label);
    })->with([
        [InquiryBudget::UnderTenLakh, 'Under BDT 10 lakh'],
        [InquiryBudget::TenToFiftyLakh, 'BDT 10 lakh – 50 lakh'],
        [InquiryBudget::FiftyLakhToOneCrore, 'BDT 50 lakh – 1 crore'],
        [InquiryBudget::OneToFiveCrore, 'BDT 1 crore – 5 crore'],
        [InquiryBudget::AboveFiveCrore, 'Above BDT 5 crore'],
        [InquiryBudget::Undecided, 'Not sure yet'],
    ]);

    // Expected: all five money ranges mention "BDT"; only "Not sure yet" does not.
    it('names the currency on every money range, but not on "not sure yet"', function () {
        $ranges = array_filter(InquiryBudget::cases(), fn (InquiryBudget $budget): bool => $budget !== InquiryBudget::Undecided);

        foreach ($ranges as $budget) {
            expect($budget->label())->toContain('BDT');
        }

        expect($ranges)->toHaveCount(5)
            ->and(InquiryBudget::Undecided->label())->not->toContain('BDT');
    });
});
