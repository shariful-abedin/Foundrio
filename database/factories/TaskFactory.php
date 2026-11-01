<?php

namespace Database\Factories;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => ucfirst(fake()->words(4, true)),
            'description' => fake()->paragraph(),
            'priority' => TaskPriority::Medium,
            'status' => TaskStatus::Pending,
            'start_date' => now()->toDateString(),
            'deadline' => now()->addWeek()->endOfDay(),
            'created_by' => User::factory()->admin(),
        ];
    }

    public function status(TaskStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
            'completed_at' => $status->isDone() ? now() : null,
        ]);
    }

    /**
     * An open task whose deadline has passed.
     */
    public function overdue(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TaskStatus::InProgress,
            'start_date' => now()->subWeeks(2)->toDateString(),
            'deadline' => now()->subDay()->endOfDay(),
        ]);
    }

    /**
     * Assign the task to the given employee once it is created.
     */
    public function assignedTo(User $employee): static
    {
        return $this->afterCreating(function (Task $task) use ($employee): void {
            $task->assignees()->attach($employee->id, ['assigned_by' => $task->created_by]);
        });
    }
}
