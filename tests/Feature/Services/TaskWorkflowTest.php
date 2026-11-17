<?php

/*
 * Tests for App\Services\TaskWorkflow: assigning employees to tasks and recording the
 * changes.
 *
 * Run: php artisan test tests/Feature/Services/TaskWorkflowTest.php
 */

use App\Enums\AuditEvent;
use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use App\Services\TaskWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

/**
 * Task details as the admin form passes them to the workflow.
 *
 * @return array{title: string, description: string, priority: string, start_date: ?string, deadline: DateTimeInterface}
 */
function workflowTaskDetails(string $title = 'Survey the north wing'): array
{
    return [
        'title' => $title,
        'description' => 'Measure and photograph the existing structure.',
        'priority' => 'medium',
        'start_date' => now()->toDateString(),
        'deadline' => now()->addWeek(),
    ];
}

/**
 * Who assigned each employee on the task, keyed by employee id.
 *
 * @return array<int, int>
 */
function assignedByPerEmployee(Task $task): array
{
    return $task->assignees()->get()->mapWithKeys(fn (User $assignee): array => [$assignee->id => (int) $assignee->pivot->assigned_by])->all();
}

describe('TaskWorkflow::syncAssignees (private, via create and update)', function () {
    // Expected: the employee who stays keeps the first admin as "assigned by"; the
    // newcomer gets the second admin; the leaver is removed.
    it('keeps the original assignment of employees who stay, adds the new ones and removes the rest', function () {
        $firstAdministrator = User::factory()->admin()->create();
        $secondAdministrator = User::factory()->admin()->create();
        [$staying, $joining, $leaving] = User::factory()->count(3)->employee()->create()->all();
        $workflow = app(TaskWorkflow::class);
        $task = $workflow->create($firstAdministrator, workflowTaskDetails(), collect([$staying, $leaving]), null);

        $workflow->update($task, workflowTaskDetails(), collect([$staying, $joining]), null, $secondAdministrator);

        expect(assignedByPerEmployee($task))->toEqualCanonicalizing([
            $staying->id => $firstAdministrator->id,
            $joining->id => $secondAdministrator->id,
        ]);
    });

    // Expected: an InvalidArgumentException "Only active employees can be assigned a
    // task." and no task is saved.
    it('refuses to assign a deactivated employee or a non-employee, and saves nothing', function (string $kind) {
        $administrator = User::factory()->admin()->create();
        $assignee = $kind === 'deactivated employee'
            ? User::factory()->employee()->inactive()->create()
            : User::factory()->admin()->create();

        expect(fn () => app(TaskWorkflow::class)->create($administrator, workflowTaskDetails(), collect([$assignee]), null))
            ->toThrow(InvalidArgumentException::class, 'Only active employees can be assigned a task.');
        expect(Task::count())->toBe(0);
    })->with(['deactivated employee', 'administrator']);
});

describe('TaskWorkflow::recordAssignmentChanges (private, via create, update and unassign)', function () {
    // Expected: "Assigned task T-… to Samiul Islam" and an unassign entry are logged;
    // only Samiul is notified.
    it('audits who joined and who left, and notifies only the employees who joined', function () {
        Notification::fake();
        $administrator = User::factory()->admin()->create();
        $staying = User::factory()->employee()->create(['name' => 'Arif Hossain']);
        $leaving = User::factory()->employee()->create(['name' => 'Tanvir Rahman']);
        $joining = User::factory()->employee()->create(['name' => 'Samiul Islam']);
        $workflow = app(TaskWorkflow::class);
        $task = $workflow->create($administrator, workflowTaskDetails(), collect([$staying, $leaving]), null);
        Notification::fake();

        $workflow->update($task, workflowTaskDetails(), collect([$staying, $joining]), null, $administrator);

        $reference = $task->reference();
        expect(ActivityLog::where('event', AuditEvent::TaskAssigned)->latest('id')->first()->description)->toBe("Assigned task {$reference} to Samiul Islam")
            ->and(ActivityLog::where('event', AuditEvent::TaskUnassigned)->sole()->properties)->toBe(['assignee_ids' => [$leaving->id]]);
        Notification::assertSentTo($joining, TaskAssigned::class);
        Notification::assertNotSentTo([$staying, $leaving], TaskAssigned::class);
    });

    // Expected: one entry "… to Arif Hossain, Tanvir Rahman and Fahim Ahmed"; no new
    // entries when the team stays the same.
    it('names several new assignees in one entry and records nothing when the team is unchanged', function () {
        Notification::fake();
        $administrator = User::factory()->admin()->create();
        $first = User::factory()->employee()->create(['name' => 'Arif Hossain']);
        $second = User::factory()->employee()->create(['name' => 'Tanvir Rahman']);
        $third = User::factory()->employee()->create(['name' => 'Fahim Ahmed']);
        $workflow = app(TaskWorkflow::class);

        $task = $workflow->create($administrator, workflowTaskDetails(), collect([$first, $second, $third]), null);
        $entriesAfterCreate = ActivityLog::whereIn('event', [AuditEvent::TaskAssigned, AuditEvent::TaskUnassigned])->count();
        $workflow->update($task, workflowTaskDetails('Renamed'), collect([$first, $second, $third]), null, $administrator);

        expect(ActivityLog::where('event', AuditEvent::TaskAssigned)->sole()->description)
            ->toBe("Assigned task {$task->reference()} to Arif Hossain, Tanvir Rahman and Fahim Ahmed")
            ->and(ActivityLog::whereIn('event', [AuditEvent::TaskAssigned, AuditEvent::TaskUnassigned])->count())->toBe($entriesAfterCreate);
    });

    // Expected: one "TaskUnassigned" entry and no notifications.
    it('audits an employee taken off the task without notifying anyone', function () {
        $administrator = User::factory()->admin()->create();
        [$first, $second] = User::factory()->count(2)->employee()->create()->all();
        $workflow = app(TaskWorkflow::class);
        $task = $workflow->create($administrator, workflowTaskDetails(), collect([$first, $second]), null);
        Notification::fake();

        $workflow->unassign($task, $second, $administrator);

        expect(ActivityLog::where('event', AuditEvent::TaskUnassigned)->sole()->properties)->toBe(['assignee_ids' => [$second->id]]);
        Notification::assertNothingSent();
    });
});
