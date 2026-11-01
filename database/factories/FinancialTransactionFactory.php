<?php

namespace Database\Factories;

use App\Enums\TransactionCategory;
use App\Enums\TransactionType;
use App\Models\FinancialTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinancialTransaction>
 */
class FinancialTransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => TransactionType::Revenue,
            'category' => TransactionCategory::ProjectPayment,
            'amount' => fake()->numberBetween(10, 500) * 1000,
            'description' => fake()->sentence(5),
            'transaction_date' => now()->toDateString(),
            'created_by' => User::factory()->superAdmin(),
        ];
    }

    public function revenue(string|int|float|null $amount = null): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => TransactionType::Revenue,
            'category' => TransactionCategory::ProjectPayment,
            'amount' => $amount ?? $attributes['amount'],
        ]);
    }

    public function expense(string|int|float|null $amount = null): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => TransactionType::Expense,
            'category' => TransactionCategory::Materials,
            'amount' => $amount ?? $attributes['amount'],
        ]);
    }
}
