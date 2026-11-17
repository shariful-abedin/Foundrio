<?php

/*
 * Tests for App\Enums\TransactionCategory: finance categories grouped by revenue and
 * expense.
 *
 * Run: php artisan test tests/Unit/Enums/TransactionCategoryTest.php
 */

use App\Enums\TransactionCategory;
use App\Enums\TransactionType;

describe('TransactionCategory::groupedOptions', function () {
    // Expected: two groups, Revenue then Expense; Revenue holds project payment, design
    // fee, consultancy fee and other income.
    it('groups revenue and expense categories under their type label', function () {
        $groups = TransactionCategory::groupedOptions();

        expect(array_keys($groups))->toBe([TransactionType::Revenue->label(), TransactionType::Expense->label()])
            ->and($groups[TransactionType::Revenue->label()])->toBe([
                'project_payment' => 'Project payment',
                'design_fee' => 'Design fee',
                'consultancy_fee' => 'Consultancy fee',
                'other_income' => 'Other income',
            ]);
    });

    // Expected: every category appears once, under the group of its own type.
    it('lists every category exactly once, in the group of its own type', function () {
        $groups = TransactionCategory::groupedOptions();
        $flattened = array_merge(...array_values($groups));

        expect(count($flattened))->toBe(count(TransactionCategory::cases()));
        foreach (TransactionCategory::cases() as $category) {
            expect($groups[$category->type()->label()])->toHaveKey($category->value, $category->label());
        }
    });
});
