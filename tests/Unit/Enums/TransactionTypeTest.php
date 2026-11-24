<?php

/*
 * Tests for App\Enums\TransactionType: the name and badge colour of revenue and
 * expense records (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Unit/Enums/TransactionTypeTest.php
 */

use App\Enums\TransactionType;

describe('TransactionType::label', function () {
    // Expected: Revenue → "Revenue" and Expense → "Expense".
    it('names both transaction types', function (TransactionType $type, string $label) {
        expect($type->label())->toBe($label);
    })->with([
        [TransactionType::Revenue, 'Revenue'],
        [TransactionType::Expense, 'Expense'],
    ]);

    // Expected: the stored values "revenue" and "expense" read back as "Revenue" and "Expense".
    it('reads stored values back as their names', function () {
        expect(TransactionType::from('revenue')->label())->toBe('Revenue')
            ->and(TransactionType::from('expense')->label())->toBe('Expense');
    });
});

describe('TransactionType::tone', function () {
    // Expected: Revenue → success (green) and Expense → danger (red).
    it('shows revenue as success and expenses as danger', function (TransactionType $type, string $tone) {
        expect($type->tone())->toBe($tone);
    })->with([
        [TransactionType::Revenue, 'success'],
        [TransactionType::Expense, 'danger'],
    ]);

    // Expected: both tones are ones the status badge supports, and they differ from each other.
    it('uses two different tones the status badge supports', function () {
        $badgeTones = ['info', 'neutral', 'progress', 'success', 'warning', 'danger', 'accent'];

        expect(TransactionType::Revenue->tone())->toBeIn($badgeTones)
            ->and(TransactionType::Expense->tone())->toBeIn($badgeTones)
            ->and(TransactionType::Revenue->tone())->not->toBe(TransactionType::Expense->tone());
    });
});
