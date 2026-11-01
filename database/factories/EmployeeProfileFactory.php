<?php

namespace Database\Factories;

use App\Enums\Department;
use App\Models\EmployeeProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeProfile>
 */
class EmployeeProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->employee(),
            'employee_code' => fake()->unique()->bothify('FDR-T####'),
            'designation' => fake()->randomElement(['Architect', 'Site Engineer', 'Structural Engineer', 'Interior Designer', 'Draftsperson']),
            'department' => fake()->randomElement(Department::cases()),
            'phone' => fake()->numerify('+880 17##-######'),
            'joined_on' => fake()->dateTimeBetween('-5 years', '-1 month'),
            'address' => fake()->streetAddress().', Dhaka',
            'bio' => null,
        ];
    }

    public function managedBy(?User $administrator): static
    {
        return $this->state(fn (array $attributes) => [
            'managed_by' => $administrator?->id,
        ]);
    }
}
