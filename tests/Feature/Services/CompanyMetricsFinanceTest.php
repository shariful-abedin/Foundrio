<?php

/*
 * Tests for the finance figures of App\Services\CompanyMetrics: company totals,
 * month-by-month results and totals per category. (Task and project counts and
 * exact decimal arithmetic were tested in Group 1, in CompanyMetricsTest.php.)
 *
 * Run: php artisan test tests/Feature/Services/CompanyMetricsFinanceTest.php
 */

use App\Enums\TransactionCategory;
use App\Enums\TransactionType;
use App\Models\FinancialTransaction;
use App\Services\CompanyMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

describe('CompanyMetrics::financialSummary', function () {
    // Expected: three revenue entries and two expense entries add up to revenue "6000.00", expenses "1500.00", balance "4500.00".
    it('adds up revenue and expenses separately', function () {
        FinancialTransaction::factory()->revenue('1000')->create();
        FinancialTransaction::factory()->revenue('2000')->create();
        FinancialTransaction::factory()->revenue('3000')->create();
        FinancialTransaction::factory()->expense('500')->create();
        FinancialTransaction::factory()->expense('1000')->create();

        expect((new CompanyMetrics)->financialSummary())->toBe(['revenue' => '6000.00', 'expenses' => '1500.00', 'balance' => '4500.00']);
    });

    // Expected: a voided (deleted) entry no longer counts in the totals.
    it('leaves voided entries out of the totals', function () {
        FinancialTransaction::factory()->revenue('1000')->create();
        FinancialTransaction::factory()->revenue('250')->create()->delete();

        expect((new CompanyMetrics)->financialSummary()['revenue'])->toBe('1000.00');
    });
});

describe('CompanyMetrics::monthlyFinancials', function () {
    // Expected: six months, oldest first, ending with the current month, labelled like "Nov ’26", with empty months at zero.
    it('lists every month in the period, oldest first, including empty ones', function () {
        $this->travelTo(Carbon::parse('2026-11-17'));

        $months = (new CompanyMetrics)->monthlyFinancials(6);

        expect($months->pluck('label')->all())->toBe(['Jun ’26', 'Jul ’26', 'Aug ’26', 'Sep ’26', 'Oct ’26', 'Nov ’26'])
            ->and($months->pluck('net')->unique()->all())->toBe([0.0]);
    });

    // Expected: October shows revenue 1000, expenses 300, net 700; an entry from before the period is ignored.
    it('adds up each month and ignores entries before the period', function () {
        $this->travelTo(Carbon::parse('2026-11-17'));
        FinancialTransaction::factory()->revenue('1000')->create(['transaction_date' => '2026-10-05']);
        FinancialTransaction::factory()->expense('300')->create(['transaction_date' => '2026-10-20']);
        FinancialTransaction::factory()->revenue('9999')->create(['transaction_date' => '2026-01-10']);

        $months = (new CompanyMetrics)->monthlyFinancials(3);

        expect($months->firstWhere('label', 'Oct ’26'))->toMatchArray(['revenue' => 1000.0, 'expenses' => 300.0, 'net' => 700.0])
            ->and($months->sum('revenue'))->toBe(1000.0);
    });
});

describe('CompanyMetrics::totalsByCategory', function () {
    // Expected: expense categories largest first: materials 800, then salaries 500.
    it('totals each category of the type, largest first', function () {
        FinancialTransaction::factory()->expense('500')->create(['category' => TransactionCategory::Salaries]);
        FinancialTransaction::factory()->expense('300')->create(['category' => TransactionCategory::Materials]);
        FinancialTransaction::factory()->expense('500')->create(['category' => TransactionCategory::Materials]);

        $totals = (new CompanyMetrics)->totalsByCategory(TransactionType::Expense);

        expect($totals->map(fn (array $row): array => [$row['category'], $row['total']])->all())
            ->toBe([[TransactionCategory::Materials, 800.0], [TransactionCategory::Salaries, 500.0]]);
    });

    // Expected: revenue entries do not appear in the expense totals; with no expenses the list is empty.
    it('ignores the other type and is empty when there is nothing to show', function () {
        FinancialTransaction::factory()->revenue('1000')->create();

        expect((new CompanyMetrics)->totalsByCategory(TransactionType::Expense))->toBeEmpty()
            ->and((new CompanyMetrics)->totalsByCategory(TransactionType::Revenue))->toHaveCount(1);
    });
});
