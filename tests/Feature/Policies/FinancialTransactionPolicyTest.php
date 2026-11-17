<?php

/*
 * Tests for App\Policies\FinancialTransactionPolicy: who may see, record and void
 * company finances.
 *
 * Run: php artisan test tests/Feature/Policies/FinancialTransactionPolicyTest.php
 */

use App\Models\FinancialTransaction;
use App\Models\User;
use App\Policies\FinancialTransactionPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('FinancialTransactionPolicy::viewAny', function () {
    // Expected: returns true.
    it('lets a super administrator see company finances', function () {
        expect((new FinancialTransactionPolicy)->viewAny(User::factory()->superAdmin()->make()))->toBeTrue();
    });

    // Expected: returns false.
    it('hides finances from administrators and employees', function (string $role) {
        expect((new FinancialTransactionPolicy)->viewAny(User::factory()->{$role}()->make()))->toBeFalse();
    })->with(['admin', 'employee']);
});

describe('FinancialTransactionPolicy::create', function () {
    // Expected: returns true.
    it('lets a super administrator record a transaction', function () {
        expect((new FinancialTransactionPolicy)->create(User::factory()->superAdmin()->make()))->toBeTrue();
    });

    // Expected: returns false.
    it('stops administrators and employees from recording transactions', function (string $role) {
        expect((new FinancialTransactionPolicy)->create(User::factory()->{$role}()->make()))->toBeFalse();
    })->with(['admin', 'employee']);
});

describe('FinancialTransactionPolicy::delete', function () {
    // Expected: returns true.
    it('lets a super administrator void a transaction', function () {
        $transaction = FinancialTransaction::factory()->revenue(1000)->create();

        expect((new FinancialTransactionPolicy)->delete(User::factory()->superAdmin()->make(), $transaction))->toBeTrue();
    });

    // Expected: false for an admin or employee, even when they created the transaction.
    it('stops anyone else from voiding a transaction, even its creator', function (string $role) {
        $user = User::factory()->{$role}()->create();
        $transaction = FinancialTransaction::factory()->expense(500)->create(['created_by' => $user->id]);

        expect((new FinancialTransactionPolicy)->delete($user, $transaction))->toBeFalse();
    })->with(['admin', 'employee']);
});
