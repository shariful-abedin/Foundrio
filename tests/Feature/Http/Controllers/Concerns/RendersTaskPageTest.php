<?php

/*
 * Tests for App\Http\Controllers\Concerns\RendersTaskPage: the shared task page used by
 * the admin and employee panels.
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Concerns/RendersTaskPageTest.php
 */

use App\Enums\AuditEvent;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Task;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * The status choices the task page should offer a role, as value => label.
 *
 * @return array<string, string>
 */
function statusChoicesFor(TaskStatus $status, UserRole $role): array
{
    return collect($status->allowedTransitionsFor($role))->mapWithKeys(fn (TaskStatus $next): array => [$next->value => $next->label()])->all();
}

describe('RendersTaskPage::taskPage (protected, via the task pages)', function () {
    // Expected: the admin and the employee each see the status options their role
    // allows, and the two lists differ.
    it('offers the administrator and the assignee only the status moves their own role allows', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $task = Task::factory()->status(TaskStatus::Completed)->assignedTo($employee)->create(['created_by' => $administrator->id]);

        $this->actingAs($administrator)->get(route('admin.tasks.show', $task))
            ->assertOk()
            ->assertViewIs('workspace.tasks.show')
            ->assertViewHas('statusOptions', statusChoicesFor(TaskStatus::Completed, UserRole::Admin));
        $this->actingAs($employee)->get(route('employee.tasks.show', $task))
            ->assertOk()
            ->assertViewHas('statusOptions', statusChoicesFor(TaskStatus::Completed, UserRole::Employee));
        expect(statusChoicesFor(TaskStatus::Completed, UserRole::Admin))->not->toBe(statusChoicesFor(TaskStatus::Completed, UserRole::Employee));
    });

    // Expected: 25 of 30 history entries are shown, starting with "Update 30".
    it('shows only the 25 most recent task history entries, newest first', function () {
        $administrator = User::factory()->admin()->create();
        $task = Task::factory()->create(['created_by' => $administrator->id]);
        foreach (range(1, 30) as $number) {
            app(ActivityLogger::class)->log(AuditEvent::TaskUpdated, "Update {$number}", $task, actor: $administrator);
        }

        $this->actingAs($administrator)->get(route('admin.tasks.show', $task))
            ->assertOk()
            ->assertViewHas('task', fn (Task $shown): bool => $shown->activities->count() === 25
                && $shown->activities->first()->description === 'Update 30');
    });
});
