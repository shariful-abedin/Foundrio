<?php

namespace Database\Factories;

use App\Enums\Department;
use App\Models\Designation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Designations made up for tests. The standard titles already exist (the
 * migration adds them), so generated names are kept distinct from those.
 *
 * @extends Factory<Designation>
 */
class DesignationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Test '.fake()->unique()->jobTitle(),
            'department' => fake()->randomElement(Department::cases()),
        ];
    }

    /**
     * Listed under the given department.
     */
    public function in(Department $department): static
    {
        return $this->state(fn (): array => ['department' => $department]);
    }
}
