<?php

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists only the employee\'s own tasks, including finished ones', function () {
    $employee = User::factory()->employee()->create();
    Task::factory()->assignedTo($employee)->create(['title' => 'My open task']);
    Task::factory()->status(TaskStatus::Approved)->assignedTo($employee)->create(['title' => 'My finished task']);
    Task::factory()->assignedTo(User::factory()->employee()->create())->create(['title' => 'A colleague\'s private task']);

    $response = $this->actingAs($employee)->get(route('employee.tasks.index'));

    $response->assertOk();
    $response->assertSeeTextInOrder(['My open task', 'My finished task']);
    $response->assertDontSeeText('A colleague\'s private task');
});

it('shows the employee their own task with its project, priority, deadline and status', function () {
    $employee = User::factory()->employee()->create();
    $task = Task::factory()->assignedTo($employee)->create(['title' => 'Survey the plot', 'description' => 'Walk the site boundary.']);

    $response = $this->actingAs($employee)->get(route('employee.tasks.show', $task));

    $response->assertOk();
    $response->assertSeeText('Survey the plot');
    $response->assertSeeText('Walk the site boundary.');
    $response->assertSeeTextInOrder(['Pending', 'Medium']);
    $response->assertSee('action="'.route('workspace.tasks.status', $task).'"', escape: false);
    $response->assertDontSee(route('admin.tasks.edit', $task));
});

it('reports another employee\'s task as not found', function () {
    $task = Task::factory()->assignedTo(User::factory()->employee()->create())->create();

    $this->actingAs(User::factory()->employee()->create())->get(route('employee.tasks.show', $task))->assertNotFound();
});

it('shows a task assigned to several employees to each of them, and to nobody else', function () {
    $employeeA = User::factory()->employee()->create();
    $employeeB = User::factory()->employee()->create();
    $outsider = User::factory()->employee()->create();
    $task = Task::factory()->assignedTo($employeeA)->assignedTo($employeeB)->create(['title' => 'Shared site visit']);

    foreach ([$employeeA, $employeeB] as $assignee) {
        $this->actingAs($assignee)->get(route('employee.tasks.index'))->assertSeeText('Shared site visit');
        $this->actingAs($assignee)->get(route('employee.tasks.show', $task))->assertOk();
    }

    $this->actingAs($outsider)->get(route('employee.tasks.index'))->assertDontSeeText('Shared site visit');
    $this->actingAs($outsider)->get(route('employee.tasks.show', $task))->assertNotFound();
});

it('lists the signed-in employee\'s tasks whatever employee id the address carries', function () {
    $employeeA = User::factory()->employee()->create();
    $employeeB = User::factory()->employee()->create();
    Task::factory()->assignedTo($employeeA)->create(['title' => 'Task of employee A']);
    Task::factory()->assignedTo($employeeB)->create(['title' => 'Task of employee B']);

    $this->actingAs($employeeA)->get(route('employee.tasks.index', ['employee' => $employeeB->id, 'user_id' => $employeeB->id]))
        ->assertOk()
        ->assertSeeText('Task of employee A')
        ->assertDontSeeText('Task of employee B');
});

it('flags an open task as overdue once its deadline has passed', function () {
    $employee = User::factory()->employee()->create();
    $task = Task::factory()->assignedTo($employee)->create(['deadline' => now()->addHour()]);

    $this->actingAs($employee)->get(route('employee.dashboard'))->assertSeeTextInOrder(['Overdue', '0']);

    $this->travel(2)->hours();

    $this->actingAs($employee)->get(route('employee.dashboard'))->assertSeeTextInOrder(['Overdue', '1']);
    $this->actingAs($employee)->get(route('employee.tasks.show', $task))->assertSeeText('Overdue');
    $this->actingAs($employee)->get(route('employee.tasks.index', ['overdue' => 1]))->assertSeeText($task->title);
});

it('escapes task content written by an administrator', function () {
    $employee = User::factory()->employee()->create();
    $task = Task::factory()->assignedTo($employee)->create(['title' => '<script>alert(1)</script> Plans', 'description' => '<img src=x onerror=alert(1)>']);

    $response = $this->actingAs($employee)->get(route('employee.tasks.show', $task));

    $response->assertDontSee('<script>alert(1)</script>', escape: false);
    $response->assertDontSee('<img src=x onerror=alert(1)>', escape: false);
    $response->assertSee('&lt;script&gt;', escape: false);
});
