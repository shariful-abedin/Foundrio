<?php

use App\Enums\AuditEvent;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
        'assignee_ids' => [test()->employee->id],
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
    'another administrator\'s employee' => [fn (User $other) => ['assignee_ids' => [User::factory()->managedBy($other)->create()->id]], 'assignee_ids.0'],
    'a deactivated employee' => [fn () => ['assignee_ids' => [User::factory()->managedBy(test()->administrator)->inactive()->create()->id]], 'assignee_ids.0'],
    'a super administrator' => [fn () => ['assignee_ids' => [User::factory()->superAdmin()->create()->id]], 'assignee_ids.0'],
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
        ->put(route('admin.tasks.update', $task), newTaskInput(['assignee_ids' => [$newEmployee->id], 'title' => 'Renamed task']))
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

it('asks for an employee first when there is nobody to assign', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('admin.tasks.create'))
        ->assertOk()
        ->assertSeeText('No employees to assign to')
        ->assertDontSee('name="assignee_ids[]"', escape: false);
});

describe('assigning several employees', function () {
    it('assigns a new task to several employees and notifies each of them', function () {
        Notification::fake();
        $colleague = User::factory()->managedBy($this->administrator)->create(['name' => 'Rafiq Hasan']);

        $response = $this->actingAs($this->administrator)->post(route('admin.tasks.store'), newTaskInput(['assignee_ids' => [$this->employee->id, $colleague->id]]));

        $task = Task::query()->sole();
        $response->assertSessionHas('status', "Task {$task->reference()} assigned to Rafiq Hasan and Sadia Islam.");
        expect($task->assignees()->pluck('users.id')->sort()->values()->all())->toBe(collect([$this->employee->id, $colleague->id])->sort()->values()->all());
        $this->assertDatabaseHas('task_user', ['task_id' => $task->id, 'user_id' => $colleague->id, 'assigned_by' => $this->administrator->id]);
        Notification::assertSentTo([$this->employee, $colleague], TaskAssigned::class);
        $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::TaskAssigned->value, 'subject_id' => $task->id]);
    });

    it('adds and removes employees when editing, leaving the others assigned as they were', function () {
        Notification::fake();
        $staying = $this->employee;
        $leaving = User::factory()->managedBy($this->administrator)->create();
        $joining = User::factory()->managedBy($this->administrator)->create();
        $task = Task::factory()->assignedTo($staying)->assignedTo($leaving)->create(['created_by' => $this->administrator->id]);
        $originalAssignment = DB::table('task_user')->where(['task_id' => $task->id, 'user_id' => $staying->id])->sole();
        $this->travel(1)->hour();

        $this->actingAs($this->administrator)
            ->put(route('admin.tasks.update', $task), newTaskInput(['assignee_ids' => [$staying->id, $joining->id]]))
            ->assertRedirect(route('admin.tasks.show', $task));

        expect($task->assignees()->pluck('users.id')->sort()->values()->all())->toBe(collect([$staying->id, $joining->id])->sort()->values()->all())
            ->and(DB::table('task_user')->where(['task_id' => $task->id, 'user_id' => $staying->id])->sole())->toEqual($originalAssignment);
        Notification::assertSentTo($joining, TaskAssigned::class);
        Notification::assertNotSentTo([$staying, $leaving], TaskAssigned::class);
        $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::TaskUnassigned->value, 'subject_id' => $task->id]);

        $this->actingAs($leaving)->get(route('employee.tasks.show', $task))->assertNotFound();
    });

    it('refuses a missing, empty, duplicated or unknown list of employees', function (Closure $assignees, string $field) {
        $response = $this->actingAs($this->administrator)->post(route('admin.tasks.store'), [...newTaskInput(), 'assignee_ids' => $assignees()]);

        $response->assertSessionHasErrors($field);
        expect(Task::query()->count())->toBe(0);
    })->with([
        'none chosen' => [fn () => [], 'assignee_ids'],
        'not a list' => [fn () => 'everyone', 'assignee_ids'],
        'the same employee twice' => [fn () => [test()->employee->id, test()->employee->id], 'assignee_ids.1'],
        'an id that does not exist' => [fn () => [99999], 'assignee_ids.0'],
        'more than 20 employees' => [fn () => User::factory()->count(21)->managedBy(test()->administrator)->create()->pluck('id')->all(), 'assignee_ids'],
    ]);

    it('keeps an employee deactivated since on the task, but never adds a deactivated one', function () {
        $task = Task::factory()->assignedTo($this->employee)->create(['created_by' => $this->administrator->id]);
        $this->employee->forceFill(['is_active' => false])->save();
        $deactivated = User::factory()->managedBy($this->administrator)->inactive()->create();

        $this->actingAs($this->administrator)->put(route('admin.tasks.update', $task), newTaskInput(['title' => 'Still assigned']))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->administrator)->put(route('admin.tasks.update', $task), newTaskInput(['assignee_ids' => [$this->employee->id, $deactivated->id]]))
            ->assertSessionHasErrors(['assignee_ids.1' => 'Choose only your own active employees.']);
        expect($task->isAssignedTo($deactivated))->toBeFalse();
    });
});

describe('deadlines when editing', function () {
    it('keeps a deadline that has already passed, but will not move a deadline into the past', function () {
        $task = Task::factory()->overdue()->assignedTo($this->employee)->create(['created_by' => $this->administrator->id]);
        $passedDeadline = $task->deadline->toDateString();

        $this->actingAs($this->administrator)
            ->put(route('admin.tasks.update', $task), newTaskInput(['start_date' => null, 'deadline' => $passedDeadline, 'title' => 'Kept deadline']))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->administrator)
            ->put(route('admin.tasks.update', $task), newTaskInput(['start_date' => null, 'deadline' => now()->subWeek()->toDateString()]))
            ->assertSessionHasErrors(['deadline' => 'The deadline cannot be in the past or before the start date.']);
        expect($task->fresh()->deadline->toDateString())->toBe($passedDeadline);
    });

    it('moves a deadline to a later date', function () {
        $task = Task::factory()->assignedTo($this->employee)->create(['created_by' => $this->administrator->id]);

        $this->actingAs($this->administrator)
            ->put(route('admin.tasks.update', $task), newTaskInput(['deadline' => now()->addMonth()->toDateString()]))
            ->assertSessionHasNoErrors();

        expect($task->fresh()->deadline->toDateTimeString())->toBe(now()->addMonth()->endOfDay()->toDateTimeString());
    });
});

describe('task list', function () {
    it('shows each task\'s description, employees, priority, deadline and status, with view, edit and delete actions', function () {
        $colleague = User::factory()->managedBy($this->administrator)->create(['name' => 'Rafiq Hasan']);
        $task = Task::factory()->assignedTo($this->employee)->assignedTo($colleague)->create([
            'created_by' => $this->administrator->id,
            'title' => 'Prepare load calculations',
            'description' => 'Calculate dead and live loads for floors 1 to 6.',
            'priority' => TaskPriority::High,
        ]);

        $response = $this->actingAs($this->administrator)->get(route('admin.tasks.index'));

        $response->assertSeeTextInOrder(['Prepare load calculations', 'Calculate dead and live loads for floors 1 to 6.', 'View', 'Edit', 'Delete', 'Rafiq Hasan, Sadia Islam', 'High', $task->deadline->format('j M Y'), 'Pending']);
        $response->assertSee('href="'.route('admin.tasks.edit', $task).'"', escape: false);
        $response->assertSee('action="'.route('admin.tasks.destroy', $task).'"', escape: false);
        $response->assertSee('name="confirm_deletion"', escape: false);
    });

    it('searches by title and filters by priority and status', function () {
        Task::factory()->assignedTo($this->employee)->create(['created_by' => $this->administrator->id, 'title' => 'Urgent structural review', 'priority' => TaskPriority::Urgent]);
        Task::factory()->assignedTo($this->employee)->status(TaskStatus::Completed)->create(['created_by' => $this->administrator->id, 'title' => 'Finished facade drawing', 'priority' => TaskPriority::Low]);

        $this->actingAs($this->administrator)->get(route('admin.tasks.index', ['search' => 'structural']))
            ->assertSeeText('Urgent structural review')->assertDontSeeText('Finished facade drawing');
        $this->actingAs($this->administrator)->get(route('admin.tasks.index', ['priority' => 'low']))
            ->assertSeeText('Finished facade drawing')->assertDontSeeText('Urgent structural review');
        $this->actingAs($this->administrator)->get(route('admin.tasks.index', ['status' => 'completed']))
            ->assertSeeText('Finished facade drawing')->assertDontSeeText('Urgent structural review');
    });

    it('shows a super administrator every task, whoever manages it', function () {
        Task::factory()->assignedTo($this->employee)->create(['created_by' => $this->administrator->id, 'title' => 'Task of this team']);
        Task::factory()->create(['title' => 'Task of another team']);

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.tasks.index'))
            ->assertSeeText('Task of this team')
            ->assertSeeText('Task of another team');
    });

    it('deletes a task only once the deletion is confirmed, keeping its assignment history', function () {
        $task = Task::factory()->assignedTo($this->employee)->create(['created_by' => $this->administrator->id]);

        $this->actingAs($this->administrator)->delete(route('admin.tasks.destroy', $task))
            ->assertSessionHasErrors(['confirm_deletion' => 'Tick the box to confirm that you want to delete this task.']);
        expect($task->fresh()->trashed())->toBeFalse();

        $this->actingAs($this->administrator)->delete(route('admin.tasks.destroy', $task), ['confirm_deletion' => '1'])
            ->assertRedirect(route('admin.tasks.index'));
        expect($task->fresh()->trashed())->toBeTrue();
        $this->assertDatabaseHas('task_user', ['task_id' => $task->id, 'user_id' => $this->employee->id]);
        $this->actingAs($this->employee)->get(route('employee.tasks.show', $task))->assertNotFound();
    });
});

it('forbids employees to create, edit, reassign or delete tasks', function () {
    $task = Task::factory()->assignedTo($this->employee)->create(['created_by' => $this->administrator->id, 'title' => 'Original title']);
    $colleague = User::factory()->managedBy($this->administrator)->create();

    $this->actingAs($this->employee)->post(route('admin.tasks.store'), newTaskInput())->assertForbidden();
    $this->actingAs($this->employee)->put(route('admin.tasks.update', $task), newTaskInput(['assignee_ids' => [$colleague->id], 'title' => 'Changed']))->assertForbidden();
    $this->actingAs($this->employee)->delete(route('admin.tasks.destroy', $task), ['confirm_deletion' => '1'])->assertForbidden();

    expect(Task::query()->count())->toBe(1)
        ->and($task->fresh())->title->toBe('Original title')->trashed()->toBeFalse()
        ->and($task->isAssignedTo($colleague))->toBeFalse();
});

/*
 * Phase 2 (Group 1) tests: one describe block per application method.
 * Run only these: php artisan test tests/Feature/Http/Controllers/Admin/TaskControllerTest.php --filter="TaskController::"
 */
describe('TaskController::create', function () {
    // Expected: the form preselects the project and employee from
    // ?project=…&employee=….
    it('preselects the project and employee given in the address', function () {
        $this->actingAs($this->administrator)
            ->get(route('admin.tasks.create', ['project' => $this->project->id, 'employee' => $this->employee->id]))
            ->assertOk()
            ->assertViewHas('selectedProjectId', $this->project->id)
            ->assertViewHas('selectedEmployeeId', $this->employee->id);
    });

    // Expected: "?project=abc" preselects nothing; an employee gets 403.
    it('ignores a preselection that is not a number, and refuses employees', function () {
        $this->actingAs($this->administrator)->get(route('admin.tasks.create', ['project' => 'abc']))
            ->assertOk()
            ->assertViewHas('selectedProjectId', null)
            ->assertViewHas('selectedEmployeeId', null);
        $this->actingAs($this->employee)->get(route('admin.tasks.create'))->assertForbidden();
    });
});

describe('TaskController::edit', function () {
    // Expected: 200 OK with the task title filled in and its assignees loaded.
    it('shows the managing administrator the edit form with the current assignees', function () {
        $task = Task::factory()->assignedTo($this->employee)->create(['created_by' => $this->administrator->id, 'title' => 'Check rebar spacing']);

        $this->actingAs($this->administrator)->get(route('admin.tasks.edit', $task))
            ->assertOk()
            ->assertViewIs('admin.tasks.edit')
            ->assertViewHas('task', fn (Task $shown): bool => $shown->relationLoaded('assignees') && $shown->assignees->contains('id', $this->employee->id))
            ->assertSee('value="Check rebar spacing"', escape: false);
    });

    // Expected: 200 for the super admin; 403 for the employee.
    it('lets the super administrator edit any task, and refuses the assignee', function () {
        $task = Task::factory()->assignedTo($this->employee)->create(['created_by' => $this->administrator->id]);

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.tasks.edit', $task))->assertOk();
        $this->actingAs($this->employee)->get(route('admin.tasks.edit', $task))->assertForbidden();
    });
});
