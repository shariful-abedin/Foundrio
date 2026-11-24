<?php

/*
 * Tests for App\Enums\TransactionCategory: the name of each ledger category and
 * whether it is revenue or an expense (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Unit/Enums/TransactionCategoryMappingTest.php
 */

use App\Enums\TransactionCategory;
use App\Enums\TransactionType;

describe('TransactionCategory::label', function () {
    // Expected: each category has its display name, e.g. materials → "Construction materials",
    // rent_and_utilities → "Rent & utilities".
    it('names every ledger category for display', function (TransactionCategory $category, string $label) {
        expect($category->label())->toBe($label);
    })->with([
        [TransactionCategory::ProjectPayment, 'Project payment'],
        [TransactionCategory::DesignFee, 'Design fee'],
        [TransactionCategory::ConsultancyFee, 'Consultancy fee'],
        [TransactionCategory::OtherIncome, 'Other income'],
        [TransactionCategory::Salaries, 'Salaries'],
        [TransactionCategory::Materials, 'Construction materials'],
        [TransactionCategory::Equipment, 'Equipment'],
        [TransactionCategory::Subcontractors, 'Subcontractors'],
        [TransactionCategory::RentAndUtilities, 'Rent & utilities'],
        [TransactionCategory::Software, 'Software & licences'],
        [TransactionCategory::Marketing, 'Marketing'],
        [TransactionCategory::Travel, 'Travel'],
        [TransactionCategory::Taxes, 'Taxes & fees'],
        [TransactionCategory::OtherExpense, 'Other expense'],
    ]);

    // Expected: 14 categories give 14 different names, so no two ledger rows look alike.
    it('gives every category a different name', function () {
        $labels = array_map(fn (TransactionCategory $category): string => $category->label(), TransactionCategory::cases());

        expect($labels)->toHaveCount(14)
            ->and(array_unique($labels))->toHaveCount(14);
    });
});

describe('TransactionCategory::type', function () {
    // Expected: project payment, design fee, consultancy fee and other income are Revenue.
    it('files income categories as revenue', function (TransactionCategory $category) {
        expect($category->type())->toBe(TransactionType::Revenue);
    })->with([
        TransactionCategory::ProjectPayment,
        TransactionCategory::DesignFee,
        TransactionCategory::ConsultancyFee,
        TransactionCategory::OtherIncome,
    ]);

    // Expected: the other ten categories (salaries … other expense) are Expense.
    it('files every other category as an expense', function (TransactionCategory $category) {
        expect($category->type())->toBe(TransactionType::Expense);
    })->with([
        TransactionCategory::Salaries,
        TransactionCategory::Materials,
        TransactionCategory::Equipment,
        TransactionCategory::Subcontractors,
        TransactionCategory::RentAndUtilities,
        TransactionCategory::Software,
        TransactionCategory::Marketing,
        TransactionCategory::Travel,
        TransactionCategory::Taxes,
        TransactionCategory::OtherExpense,
    ]);
});
