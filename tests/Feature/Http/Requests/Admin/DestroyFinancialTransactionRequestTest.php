<?php

/*
 * Tests for App\Http\Requests\Admin\DestroyFinancialTransactionRequest: who may
 * void a finance entry, and the "tick to confirm" box.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Admin/DestroyFinancialTransactionRequestTest.php
 */

use App\Http\Requests\Admin\DestroyFinancialTransactionRequest;
use App\Models\FinancialTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

describe('DestroyFinancialTransactionRequest::authorize', function () {
    // Expected: the super administrator may void an entry.
    it('lets the super administrator void an entry', function () {
        $result = $this->submitFormRequest(DestroyFinancialTransactionRequest::class, ['confirm_deletion' => '1'], User::factory()->superAdmin()->create(), ['transaction' => FinancialTransaction::factory()->revenue(500)->create()], 'DELETE');

        expect($result->authorized)->toBeTrue();
    });

    // Expected: an administrator is refused with 403.
    it('refuses an administrator', function () {
        $result = $this->submitFormRequest(DestroyFinancialTransactionRequest::class, ['confirm_deletion' => '1'], User::factory()->admin()->create(), ['transaction' => FinancialTransaction::factory()->expense(200)->create()], 'DELETE');

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(403);
    });
});

describe('DestroyFinancialTransactionRequest::rules', function () {
    // Expected: a missing confirmation fails on "confirm_deletion".
    it('requires the confirmation box to be ticked', function () {
        $result = $this->submitFormRequest(DestroyFinancialTransactionRequest::class, [], User::factory()->superAdmin()->create(), ['transaction' => FinancialTransaction::factory()->revenue(500)->create()], 'DELETE');

        expect($result->errors)->toHaveKey('confirm_deletion');
    });

    // Expected: a ticked box passes.
    it('passes once the box is ticked', function () {
        $result = $this->submitFormRequest(DestroyFinancialTransactionRequest::class, ['confirm_deletion' => 'yes'], User::factory()->superAdmin()->create(), ['transaction' => FinancialTransaction::factory()->revenue(500)->create()], 'DELETE');

        expect($result->passed())->toBeTrue();
    });
});

describe('DestroyFinancialTransactionRequest::messages', function () {
    // Expected: the message "Tick the box to confirm that you want to void this entry."
    it('explains what to do when the box is not ticked', function () {
        $result = $this->submitFormRequest(DestroyFinancialTransactionRequest::class, ['confirm_deletion' => '0'], User::factory()->superAdmin()->create(), ['transaction' => FinancialTransaction::factory()->revenue(500)->create()], 'DELETE');

        expect($result->error('confirm_deletion'))->toBe('Tick the box to confirm that you want to void this entry.');
    });

    // Expected: every custom message belongs to a field that has a rule.
    it('only has messages for fields that are validated', function () {
        $request = new DestroyFinancialTransactionRequest;

        foreach (array_keys($request->messages()) as $key) {
            expect($request->rules())->toHaveKey(explode('.', $key)[0]);
        }
    });
});
