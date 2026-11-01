<?php

use App\Enums\AuditEvent;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->administrator = User::factory()->admin()->create();
    $this->employee = User::factory()->managedBy($this->administrator)->create(['name' => 'Sadia Islam']);
    $this->project = Project::factory()->managedBy($this->administrator)->create(['name' => 'Banani Tower']);
});

/**
 * @return array<string, mixed>
 */
function newTaskInput(array $overrides = []): array
{
    return [
        'title' => 'Prepare load calculations',
        'description' => 'Calculate dead and live loads for floors 1 to 6.',
        'assignee_id' => test()->employee->id,
        'project_id' => test()->project->id,
        'priority' => 'critical',
        'start_date' => now()->toDateString(),
        'deadline' => now()->addWeek()->toDateString(),
        ...$overrides,
    ];
}

it('assigns a task that the employee sees on their dashboard straight away', function () {
    Notification::fake();

    $response = $this->actingAs($this->administrator)->post(route('admin.tasks.store'), newTaskInput());

    $task = Task::query()->sole();
    $response->assertRedirect(route('admin.tasks.show', $task));
    expect($task)
        ->status->toBe(TaskStatus::Pending)
        ->priority->toBe(TaskPriority::Urgent)
        ->created_by->toBe($this->administrator->id)
        ->project_id->toBe($this->project->id)
        ->and($task->deadline->toDateTimeString())->toBe(now()->addWeek()->endOfDay()->toDateTimeString())
        ->and($task->isAssignedTo($this->employee))->toBeTrue();
    Notification::assertSentTo($this->employee, TaskAssigned::class);
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::TaskCreated->value, 'subject_id' => $task->id]);

    $this->actingAs($this->employee)->get(route('employee.dashboard'))
        ->assertOk()
        ->assertSeeText('Prepare load calculations')
        ->assertSeeText('Banani Tower')
        ->assertSeeText('Urgent');
});

it('only lets an administrator assign their own employees and projects', function (Closure $input, string $field) {
    $otherAdministrator = User::factory()->admin()->create();

    $response = $this->actingAs($this->administrator)->post(route('admin.tasks.store'), newTaskInput($input($otherAdministrator)));

    $response->assertSessionHasErrors($field);
    expect(Task::query()->count())->toBe(0);
})->with([
    'another administrator\'s employee' => [fn (User $other) => ['assignee_id' => User::factory()->managedBy($other)->create()->id], 'assignee_id'],
    'a deactivated employee' => [fn () => ['assignee_id' => User::factory()->managedBy(test()->administrator)->inactive()->create()->id], 'assignee_id'],
    'a super administrator' => [fn () => ['assignee_id' => User::factory()->superAdmin()->create()->id], 'assignee_id'],
    'another administrator\'s project' => [fn (User $other) => ['project_id' => Project::factory()->managedBy($other)->create()->id], 'project_id'],
]);

it('refuses a deadline in the past or before the start date', function (array $dates) {
    $response = $this->actingAs($this->administrator)->post(route('admin.tasks.store'), newTaskInput($dates));

    $response->assertSessionHasErrors(['deadline' => 'The deadline cannot be in the past or before the start date.']);
})->with([
    'in the past' => [['start_date' => null, 'deadline' => now()->subDay()->toDateString()]],
    'before the start date' => [['start_date' => now()->addWeeks(2)->toDateString(), 'deadline' => now()->addWeek()->toDateString()]],
]);

it('lists tasks with filters for status, employee and overdue work', function () {
    Task::factory()->assignedTo($this->employee)->create(['title' => 'On track task', 'created_by' => $this->administrator->id]);
    Task::factory()->overdue()->assignedTo($this->employee)->create(['title' => 'Late task', 'created_by' => $this->administrator->id]);
    Task::factory()->create(['title' => 'Someone else\'s task']);

    $this->actingAs($this->administrator)->get(route('admin.tasks.index'))
        ->assertOk()
        ->assertSeeTextInOrder(['Late task', 'Overdue', 'On track task'])
        ->assertDontSeeText('Someone else\'s task');

    $this->actingAs($this->administrator)->get(route('admin.tasks.index', ['overdue' => 1]))
        ->assertSeeText('Late task')
        ->assertDontSeeText('On track task');
});

it('reassigns a task and notifies the new employee', function () {
    Notification::fake();
    $task = Task::factory()->assignedTo($this->employee)->create(['created_by' => $this->administrator->id]);
    $newEmployee = User::factory()->managedBy($this->administrator)->create();

    $this->actingAs($this->administrator)
        ->put(route('admin.tasks.update', $task), newTaskInput(['assignee_id' => $newEmployee->id, 'title' => 'Renamed task']))
        ->assertRedirect(route('admin.tasks.show', $task));

    expect($task->fresh()->title)->toBe('Renamed task')
        ->and($task->isAssignedTo($newEmployee))->toBeTrue()
        ->and($task->isAssignedTo($this->employee))->toBeFalse();
    Notification::assertSentTo($newEmployee, TaskAssigned::class);
    Notification::assertNotSentTo($this->employee, TaskAssigned::class);
});

it('deletes a task once confirmed, removing it from the employee\'s list', function () {
    $task = Task::factory()->assignedTo($this->employee)->create(['created_by' => $this->administrator->id, 'title' => 'Obsolete task']);

    $this->actingAs($this->administrator)->delete(route('admin.tasks.destroy', $task), ['confirm_deletion' => '1'])
        ->assertRedirect(route('admin.tasks.index'));

    expect($task->fresh()->trashed())->toBeTrue();
    $this->actingAs($this->employee)->get(route('employee.tasks.index'))->assertDontSeeText('Obsolete task');
});

it('reports another administrator\'s task as not found', function () {
    $task = Task::factory()->create();

    $this->actingAs($this->administrator)->get(route('admin.tasks.show', $task))->assertNotFound();
    $this->actingAs($this->administrator)->get(route('admin.tasks.edit', $task))->assertNotFound();
});
