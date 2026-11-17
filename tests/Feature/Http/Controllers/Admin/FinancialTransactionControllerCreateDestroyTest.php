<?php

/*
 * Tests for App\Http\Controllers\Admin\FinancialTransactionController: the "new
 * entry" form (create) and voiding an entry (destroy).
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Admin/FinancialTransactionControllerCreateDestroyTest.php
 */

use App\Enums\AuditEvent;
use App\Models\ActivityLog;
use App\Models\FinancialTransaction;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('FinancialTransactionController::create', function () {
    // Expected: the form offers both types, the categories grouped by type and the projects sorted by name, and
    // ?type=expense preselects "expense".
    it('shows the super administrator the form, preselecting the type from the address', function () {
        $zeta = Project::factory()->create(['name' => 'Zeta Tower']);
        $alpha = Project::factory()->create(['name' => 'Alpha Court']);

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.finance.create', ['type' => 'expense']))
            ->assertOk()
            ->assertViewHas('types', ['revenue' => 'Revenue', 'expense' => 'Expense'])
            ->assertViewHas('categories', fn (array $groups): bool => array_keys($groups) === ['Revenue', 'Expense'])
            ->assertViewHas('projects', [$alpha->id => 'Alpha Court', $zeta->id => 'Zeta Tower'])
            ->assertViewHas('selectedType', 'expense');
    });

    // Expected: an unknown ?type=gift preselects nothing, and an administrator gets 403.
    it('ignores an unknown type and refuses administrators', function () {
        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.finance.create', ['type' => 'gift']))
            ->assertViewHas('selectedType', null);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.finance.create'))->assertForbidden();
    });
});

describe('FinancialTransactionController::destroy', function () {
    // Expected: voiding audits the type and amount and says "Entry TX-… was voided."
    it('audits the voided entry with its type and amount', function () {
        $transaction = FinancialTransaction::factory()->expense('1250.50')->create();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->delete(route('admin.finance.destroy', $transaction), ['confirm_deletion' => '1'])
            ->assertRedirect(route('admin.finance.index'))
            ->assertSessionHas('status', "Entry {$transaction->reference()} was voided.");

        expect(ActivityLog::where('event', AuditEvent::TransactionVoided)->sole()->properties)->toBe(['type' => 'expense', 'amount' => '1250.50']);
    });

    // Expected: an administrator gets 403 and the entry is not voided.
    it('refuses an administrator', function () {
        $transaction = FinancialTransaction::factory()->revenue('500')->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('admin.finance.destroy', $transaction), ['confirm_deletion' => '1'])
            ->assertForbidden();

        expect($transaction->fresh()->trashed())->toBeFalse();
    });
});
