<?php

/*
 * Tests for App\Models\FinancialTransaction: who recorded an entry, the project it
 * belongs to and the revenue and expenses query scopes (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Models/FinancialTransactionRelationsAndScopesTest.php
 */

use App\Enums\TransactionType;
use App\Models\FinancialTransaction;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('FinancialTransaction::creator', function () {
    // Expected: the super administrator in created_by.
    it('returns the user who recorded the entry', function () {
        $creator = User::factory()->superAdmin()->create();
        $entry = FinancialTransaction::factory()->create(['created_by' => $creator->id]);

        expect($entry->creator->is($creator))->toBeTrue();
    });

    // Expected: the creator is still returned after their account is deleted, so the
    // ledger keeps its history.
    it('still finds a creator whose account was deleted', function () {
        User::factory()->superAdmin()->create(['name' => 'Original Super Admin']);
        $creator = User::factory()->superAdmin()->create(['name' => 'Former Ledger Keeper']);
        $entry = FinancialTransaction::factory()->create(['created_by' => $creator->id]);
        $creator->delete();

        expect($entry->fresh()->creator?->name)->toBe('Former Ledger Keeper');
    });
});

describe('FinancialTransaction::project', function () {
    // Expected: the linked project; an entry with no project (general overhead) gives null.
    it('returns the linked project, or null for a general entry', function () {
        $project = Project::factory()->create();
        $linked = FinancialTransaction::factory()->create(['project_id' => $project->id]);
        $general = FinancialTransaction::factory()->create(['project_id' => null]);

        expect($linked->project->is($project))->toBeTrue()
            ->and($general->project)->toBeNull();
    });

    // Expected: a deleted project is still returned, so old entries keep their project.
    it('still finds a deleted project', function () {
        $project = Project::factory()->create(['name' => 'Uttara Plaza']);
        $entry = FinancialTransaction::factory()->create(['project_id' => $project->id]);
        $project->delete();

        expect($entry->fresh()->project?->name)->toBe('Uttara Plaza');
    });
});

describe('FinancialTransaction::revenue (query scope)', function () {
    // Expected: only the two revenue entries, not the expense.
    it('selects only revenue entries', function () {
        $revenue = FinancialTransaction::factory()->revenue()->count(2)->create();
        FinancialTransaction::factory()->expense()->create();

        expect(FinancialTransaction::query()->revenue()->orderBy('id')->pluck('id')->all())->toBe($revenue->pluck('id')->all())
            ->and(FinancialTransaction::query()->revenue()->get()->every(fn ($entry) => $entry->type === TransactionType::Revenue))->toBeTrue();
    });

    // Expected: total revenue is 15000.00 (10000 + 5000); the expense and the deleted
    // revenue entry are not counted.
    it('totals revenue without expenses or deleted entries', function () {
        FinancialTransaction::factory()->revenue(10000)->create();
        FinancialTransaction::factory()->revenue(5000)->create();
        FinancialTransaction::factory()->revenue(70000)->create()->delete();
        FinancialTransaction::factory()->expense(3000)->create();

        expect((float) FinancialTransaction::query()->revenue()->sum('amount'))->toBe(15000.0);
    });
});

describe('FinancialTransaction::expenses (query scope)', function () {
    // Expected: only the two expense entries, not the revenue.
    it('selects only expense entries', function () {
        $expenses = FinancialTransaction::factory()->expense()->count(2)->create();
        FinancialTransaction::factory()->revenue()->create();

        expect(FinancialTransaction::query()->expenses()->orderBy('id')->pluck('id')->all())->toBe($expenses->pluck('id')->all())
            ->and(FinancialTransaction::query()->expenses()->get()->every(fn ($entry) => $entry->type === TransactionType::Expense))->toBeTrue();
    });

    // Expected: total expenses are 4500.00 (3000 + 1500); the revenue and the deleted
    // expense are not counted.
    it('totals expenses without revenue or deleted entries', function () {
        FinancialTransaction::factory()->expense(3000)->create();
        FinancialTransaction::factory()->expense(1500)->create();
        FinancialTransaction::factory()->expense(9900)->create()->delete();
        FinancialTransaction::factory()->revenue(20000)->create();

        expect((float) FinancialTransaction::query()->expenses()->sum('amount'))->toBe(4500.0);
    });
});
