<?php

/*
 * Tests for App\Models\FinancialTransaction: the reference shown for a transaction.
 *
 * Run: php artisan test tests/Feature/Models/FinancialTransactionTest.php
 */

use App\Models\FinancialTransaction;

describe('FinancialTransaction::reference', function () {
    // Expected: id 84 → "TX-0084" and id 1 → "TX-0001".
    it('pads the id to four digits after the TX- prefix', function (int $id, string $reference) {
        expect((new FinancialTransaction)->forceFill(['id' => $id])->reference())->toBe($reference);
    })->with([[84, 'TX-0084'], [1, 'TX-0001']]);

    // Expected: id 54321 → "TX-54321" (no digits are cut off).
    it('keeps every digit of a long id', function () {
        expect((new FinancialTransaction)->forceFill(['id' => 54321])->reference())->toBe('TX-54321');
    });
});
