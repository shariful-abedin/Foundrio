<?php

namespace Database\Factories;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Builds internal company projects (not published to the website portfolio).
 *
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(3, true)).' '.fake()->randomElement(['Residence', 'Tower', 'Complex', 'Office', 'Pavilion']);

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'category' => fake()->randomElement(ProjectCategory::cases()),
            'status' => ProjectStatus::InDesign,
            'location' => fake()->randomElement(['Gulshan, Dhaka', 'Banani, Dhaka', 'Uttara, Dhaka', 'Chattogram', 'Sylhet']),
            'client' => fake()->company(),
            'summary' => fake()->sentence(10),
            'description' => fake()->paragraphs(2, true),
            'start_date' => now()->subMonths(2)->toDateString(),
            'due_date' => now()->addMonths(6)->toDateString(),
            'budget' => fake()->numberBetween(50, 5000) * 100000,
            'manager_id' => null,
            'is_published' => false,
        ];
    }

    public function status(ProjectStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
        ]);
    }

    public function managedBy(?User $administrator): static
    {
        return $this->state(fn (array $attributes) => [
            'manager_id' => $administrator?->id,
        ]);
    }
}
