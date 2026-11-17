<?php

/*
 * Tests for App\Http\Requests\Admin\StoreFinancialTransactionRequest: recording a
 * revenue or expense entry in company finances.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Admin/StoreFinancialTransactionRequestTest.php
 */

use App\Http\Requests\Admin\StoreFinancialTransactionRequest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

/**
 * A valid revenue entry.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function newTransactionForm(array $overrides = []): array
{
    return [
        'type' => 'revenue',
        'category' => 'project_payment',
        'amount' => '150000.50',
        'description' => 'Second instalment, Banani Tower',
        'transaction_date' => now()->toDateString(),
        ...$overrides,
    ];
}

describe('StoreFinancialTransactionRequest::authorize', function () {
    // Expected: the super administrator may record transactions.
    it('lets the super administrator record a transaction', function () {
        $result = $this->submitFormRequest(StoreFinancialTransactionRequest::class, newTransactionForm(), User::factory()->superAdmin()->create());

        expect($result->authorized)->toBeTrue();
    });

    // Expected: an administrator is refused with 403.
    it('refuses administrators', function () {
        $result = $this->submitFormRequest(StoreFinancialTransactionRequest::class, newTransactionForm(), User::factory()->admin()->create());

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(403);
    });
});

describe('StoreFinancialTransactionRequest::rules', function () {
    // Expected: a complete entry linked to an existing project passes.
    it('accepts a complete entry linked to a project', function () {
        $result = $this->submitFormRequest(StoreFinancialTransactionRequest::class, newTransactionForm(['project_id' => Project::factory()->create()->id]), User::factory()->superAdmin()->create());

        expect($result->passed())->toBeTrue();
    });

    // Expected: a deleted project cannot be linked, and the amount must not exceed 9,999,999,999,999.99.
    it('refuses a deleted project and an amount above the maximum', function () {
        $project = Project::factory()->create();
        $project->delete();

        $result = $this->submitFormRequest(StoreFinancialTransactionRequest::class, newTransactionForm(['project_id' => $project->id, 'amount' => '10000000000000']), User::factory()->superAdmin()->create());

        expect($result->errors)->toHaveKeys(['project_id', 'amount']);
    });
});

describe('StoreFinancialTransactionRequest::after', function () {
    // Expected: revenue with an expense category ("materials") gets "Choose a category listed under Revenue."
    it('refuses a category that belongs to the other type', function () {
        $result = $this->submitFormRequest(StoreFinancialTransactionRequest::class, newTransactionForm(['type' => 'revenue', 'category' => 'materials']), User::factory()->superAdmin()->create());

        expect($result->error('category'))->toBe('Choose a category listed under Revenue.');
    });

    // Expected: when the type itself is invalid, only the type is reported, without a second category error.
    it('skips the category check when the type is already invalid', function () {
        $result = $this->submitFormRequest(StoreFinancialTransactionRequest::class, newTransactionForm(['type' => 'gift', 'category' => 'materials']), User::factory()->superAdmin()->create());

        expect($result->errors)->toHaveKey('type')
            ->and($result->errors)->not->toHaveKey('category');
    });
});

describe('StoreFinancialTransactionRequest::messages', function () {
    // Expected: "The amount must be greater than zero." and "Enter the amount with at most two decimal places."
    it('explains what is wrong with the amount', function (string $amount, string $message) {
        $result = $this->submitFormRequest(StoreFinancialTransactionRequest::class, newTransactionForm(['amount' => $amount]), User::factory()->superAdmin()->create());

        expect($result->error('amount'))->toBe($message);
    })->with([
        'zero' => ['0', 'The amount must be greater than zero.'],
        'three decimals' => ['10.555', 'Enter the amount with at most two decimal places.'],
    ]);

    // Expected: "The date cannot be in the future." for tomorrow's date.
    it('refuses a date in the future with a clear message', function () {
        $result = $this->submitFormRequest(StoreFinancialTransactionRequest::class, newTransactionForm(['transaction_date' => now()->addDay()->toDateString()]), User::factory()->superAdmin()->create());

        expect($result->error('transaction_date'))->toBe('The date cannot be in the future.');
    });
});
