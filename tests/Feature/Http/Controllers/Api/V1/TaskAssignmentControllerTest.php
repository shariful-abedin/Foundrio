<?php

use App\Enums\AuditEvent;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-11-04 10:00:00');
    $this->administrator = User::factory()->admin()->create();
    $this->employeeA = User::factory()->managedBy($this->administrator)->create();
    $this->employeeB = User::factory()->managedBy($this->administrator)->create();
    $this->task = Task::factory()->assignedTo($this->employeeA)->create([
        'created_by' => $this->administrator->id,
        'start_date' => '2026-11-04',
        'deadline' => '2026-11-20 23:59:59',
    ]);
});

/**
 * @return list<int>
 */
function assigneeIdsOf(Task $task): array
{
    return $task->assignees()->pluck('users.id')->sort()->values()->all();
}

describe('replacing the assignment', function () {
    it('assigns the task to one employee', function () {
        $response = $this->actingAs($this->administrator)->putJson(route('api.v1.tasks.assignment.update', $this->task), [
            'assignee_ids' => [$this->employeeB->id],
            'deadline' => '2026-11-25',
        ]);

        $response->assertOk()
            ->assertJsonCount(1, 'data.assignees')
            ->assertJsonPath('data.assignees.0.id', $this->employeeB->id);
        expect(assigneeIdsOf($this->task))->toBe([$this->employeeB->id]);
    });

    it('assigns the task to several employees and notifies only the ones added', function () {
        Notification::fake();

        $this->actingAs($this->administrator)->putJson(route('api.v1.tasks.assignment.update', $this->task), [
            'assignee_ids' => [$this->employeeA->id, $this->employeeB->id],
            'deadline' => '2026-11-20',
        ])->assertOk()->assertJsonCount(2, 'data.assignees');

        expect(assigneeIdsOf($this->task))->toBe(collect([$this->employeeA->id, $this->employeeB->id])->sort()->values()->all());
        Notification::assertSentTo($this->employeeB, TaskAssigned::class);
        Notification::assertNotSentTo($this->employeeA, TaskAssigned::class);
        $this->assertDatabaseHas('task_user', ['task_id' => $this->task->id, 'user_id' => $this->employeeB->id, 'assigned_by' => $this->administrator->id]);
    });

    it('removes the employees left out and keeps the rest as they were', function () {
        $employeeC = User::factory()->managedBy($this->administrator)->create();
        $this->task->assignees()->attach($this->employeeB->id, ['assigned_by' => $this->administrator->id]);
        $keptAssignment = DB::table('task_user')->where(['task_id' => $this->task->id, 'user_id' => $this->employeeB->id])->sole();
        $this->travel(1)->hour();

        $this->actingAs($this->administrator)->putJson(route('api.v1.tasks.assignment.update', $this->task), [
            'assignee_ids' => [$this->employeeB->id, $employeeC->id],
            'deadline' => '2026-11-20',
        ])->assertOk();

        expect(assigneeIdsOf($this->task))->toBe(collect([$this->employeeB->id, $employeeC->id])->sort()->values()->all())
            ->and(DB::table('task_user')->where(['task_id' => $this->task->id, 'user_id' => $this->employeeB->id])->sole())->toEqual($keptAssignment);
        $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::TaskUnassigned->value, 'subject_id' => $this->task->id]);
    });

    it('moves the deadline and records it', function () {
        $this->actingAs($this->administrator)->putJson(route('api.v1.tasks.assignment.update', $this->task), [
            'assignee_ids' => [$this->employeeA->id],
            'deadline' => '2026-12-15',
        ])->assertOk()->assertJsonPath('data.deadline', fn (string $deadline): bool => str_starts_with($deadline, '2026-12-15T23:59:59'));

        expect($this->task->fresh()->deadline->toDateTimeString())->toBe('2026-12-15 23:59:59')
            ->and(assigneeIdsOf($this->task))->toBe([$this->employeeA->id]);
        $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::TaskUpdated->value, 'subject_id' => $this->task->id, 'description' => "Moved the deadline of task {$this->task->reference()} to 15 Dec 2026"]);
    });

    it('keeps a deadline that has already passed', function () {
        $this->travelTo('2026-11-25 10:00:00');

        $this->actingAs($this->administrator)->putJson(route('api.v1.tasks.assignment.update', $this->task), [
            'assignee_ids' => [$this->employeeA->id, $this->employeeB->id],
            'deadline' => '2026-11-20',
        ])->assertOk();

        expect(assigneeIdsOf($this->task))->toHaveCount(2);
    });

    it('rejects an invalid assignment and leaves the task unchanged', function (Closure $input, string $field) {
        $response = $this->actingAs($this->administrator)->putJson(route('api.v1.tasks.assignment.update', $this->task), [
            'assignee_ids' => [$this->employeeB->id],
            'deadline' => '2026-11-25',
            ...$input(),
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors([$field]);
        expect(assigneeIdsOf($this->task))->toBe([$this->employeeA->id])
            ->and($this->task->fresh()->deadline->toDateString())->toBe('2026-11-20');
    })->with([
        'no employees' => [fn () => ['assignee_ids' => []], 'assignee_ids'],
        'employees missing' => [fn () => ['assignee_ids' => null], 'assignee_ids'],
        'the same employee twice' => [fn () => ['assignee_ids' => [test()->employeeB->id, test()->employeeB->id]], 'assignee_ids.1'],
        'an id that does not exist' => [fn () => ['assignee_ids' => [99999]], 'assignee_ids.0'],
        'a deactivated employee' => [fn () => ['assignee_ids' => [User::factory()->managedBy(test()->administrator)->inactive()->create()->id]], 'assignee_ids.0'],
        'another administrator\'s employee' => [fn () => ['assignee_ids' => [User::factory()->managedBy(User::factory()->admin()->create())->create()->id]], 'assignee_ids.0'],
        'an administrator account' => [fn () => ['assignee_ids' => [test()->administrator->id]], 'assignee_ids.0'],
        'a deadline that is not a date' => [fn () => ['deadline' => 'next friday-ish'], 'deadline'],
        'a deadline in the past' => [fn () => ['deadline' => '2026-11-01'], 'deadline'],
        'a deadline before the start date' => [fn () => ['deadline' => '2026-11-03'], 'deadline'],
        'no deadline' => [fn () => ['deadline' => null], 'deadline'],
    ]);

    it('reports another administrator\'s task as not found and leaves it unchanged', function () {
        $otherTask = Task::factory()->create();
        $assignees = assigneeIdsOf($otherTask);

        $this->actingAs($this->administrator)->putJson(route('api.v1.tasks.assignment.update', $otherTask), [
            'assignee_ids' => [$this->employeeB->id],
            'deadline' => '2026-11-25',
        ])->assertNotFound()->assertExactJson(['message' => 'Not found.']);

        expect(assigneeIdsOf($otherTask))->toBe($assignees);
    });
});

describe('removing one employee', function () {
    it('takes the employee off the task, who then no longer sees it', function () {
        $this->task->assignees()->attach($this->employeeB->id, ['assigned_by' => $this->administrator->id]);

        $this->actingAs($this->administrator)->deleteJson(route('api.v1.tasks.assignees.destroy', [$this->task, $this->employeeB]))
            ->assertOk()
            ->assertJsonCount(1, 'data.assignees')
            ->assertJsonPath('data.assignees.0.id', $this->employeeA->id);

        expect(assigneeIdsOf($this->task))->toBe([$this->employeeA->id]);
        $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::TaskUnassigned->value, 'subject_id' => $this->task->id]);
        $this->actingAs($this->employeeB)->get(route('employee.tasks.show', $this->task))->assertNotFound();
    });

    it('refuses to remove the only assigned employee', function () {
        $this->actingAs($this->administrator)->deleteJson(route('api.v1.tasks.assignees.destroy', [$this->task, $this->employeeA]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['employee' => 'A task needs at least one assigned employee. Assign someone else first.']);

        expect(assigneeIdsOf($this->task))->toBe([$this->employeeA->id]);
    });

    it('reports an employee who is not on the task as not found', function () {
        $this->actingAs($this->administrator)->deleteJson(route('api.v1.tasks.assignees.destroy', [$this->task, $this->employeeB]))
            ->assertNotFound()
            ->assertExactJson(['message' => 'Not found.']);
    });

    it('reports another administrator\'s task as not found', function () {
        $employee = User::factory()->employee()->create();
        $otherTask = Task::factory()->assignedTo($employee)->assignedTo(User::factory()->employee()->create())->create();

        $this->actingAs($this->administrator)->deleteJson(route('api.v1.tasks.assignees.destroy', [$otherTask, $employee]))->assertNotFound();

        expect($otherTask->isAssignedTo($employee))->toBeTrue();
    });
});
