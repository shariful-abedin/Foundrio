<?php

use App\Enums\AuditEvent;
use App\Enums\TransactionCategory;
use App\Enums\TransactionType;
use App\Models\FinancialTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('calculates the company balance as total revenue minus total expenses', function () {
    FinancialTransaction::factory()->revenue('1000000.25')->create();
    FinancialTransaction::factory()->revenue('500000.50')->create();
    FinancialTransaction::factory()->expense('300000.10')->create();
    FinancialTransaction::factory()->expense('999999.00')->create()->delete();

    $response = $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.finance.index'));

    $response->assertOk();
    $response->assertSeeTextInOrder([
        'Total revenue', 'BDT 1,500,000.75',
        'Total expenses', 'BDT 300,000.10',
        'Company balance', 'BDT 1,200,000.65',
    ]);
});

it('records revenue against the signed-in super administrator', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $response = $this->actingAs($superAdmin)->post(route('admin.finance.store'), [
        'type' => 'revenue',
        'category' => 'design_fee',
        'amount' => '250000.75',
        'description' => 'Design fee — phase one',
        'transaction_date' => now()->toDateString(),
        'created_by' => User::factory()->admin()->create()->id,
    ]);

    $response->assertRedirect(route('admin.finance.index'));
    expect(FinancialTransaction::query()->sole())
        ->type->toBe(TransactionType::Revenue)
        ->category->toBe(TransactionCategory::DesignFee)
        ->amount->toBe('250000.75')
        ->description->toBe('Design fee — phase one')
        ->created_by->toBe($superAdmin->id);
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::TransactionRecorded->value, 'user_id' => $superAdmin->id]);
});

it('validates financial records', function (array $input, array $errors) {
    $response = $this->actingAs(User::factory()->superAdmin()->create())->post(route('admin.finance.store'), [
        'type' => 'expense',
        'category' => 'materials',
        'amount' => '100',
        'description' => 'Cement',
        'transaction_date' => now()->toDateString(),
        ...$input,
    ]);

    $response->assertSessionHasErrors($errors);
    expect(FinancialTransaction::query()->count())->toBe(0);
})->with([
    'category of the other type' => [['category' => 'project_payment'], ['category' => 'Choose a category listed under Expense.']],
    'zero amount' => [['amount' => '0'], ['amount' => 'The amount must be greater than zero.']],
    'negative amount' => [['amount' => '-50'], ['amount']],
    'three decimals' => [['amount' => '10.555'], ['amount' => 'Enter the amount with at most two decimal places.']],
    // Resolved when the test runs, so "tomorrow" uses the app's time zone.
    'future date' => [fn (): array => ['transaction_date' => now()->addDay()->toDateString()], ['transaction_date' => 'The date cannot be in the future.']],
    'missing description' => [['description' => ''], ['description']],
]);

it('filters the transaction history by type', function () {
    FinancialTransaction::factory()->revenue()->create(['description' => 'Client instalment']);
    FinancialTransaction::factory()->expense()->create(['description' => 'Steel purchase']);

    $response = $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.finance.index', ['type' => 'expense']));

    $response->assertSeeText('Steel purchase')->assertDontSeeText('Client instalment');
});

it('voids an entry once confirmed, removing it from the totals but keeping it on record', function () {
    $transaction = FinancialTransaction::factory()->revenue(1000)->create();
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)->delete(route('admin.finance.destroy', $transaction))->assertSessionHasErrors('confirm_deletion');
    $this->actingAs($superAdmin)->delete(route('admin.finance.destroy', $transaction), ['confirm_deletion' => '1'])
        ->assertRedirect(route('admin.finance.index'));

    expect($transaction->fresh()->trashed())->toBeTrue();
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::TransactionVoided->value, 'subject_id' => $transaction->id]);
});

it('keeps company finances off the administrator dashboard and reports', function (string $routeName) {
    FinancialTransaction::factory()->revenue(7654321)->create();

    $response = $this->actingAs(User::factory()->admin()->create())->get(route($routeName));

    $response->assertOk();
    $response->assertDontSeeText('Company balance');
    $response->assertDontSeeText('7,654,321');
})->with(['admin.dashboard', 'admin.reports.index']);
