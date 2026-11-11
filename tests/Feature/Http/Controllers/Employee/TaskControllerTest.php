<?php

use App\Enums\TaskPriority;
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

it('lists each task with its description, priority, deadline, status and who assigned it when', function () {
    $this->travelTo('2026-11-03 09:00:00');
    $employee = User::factory()->employee()->create();
    $administrator = User::factory()->admin()->create(['name' => 'Shariful Abedin']);
    $task = Task::factory()->create([
        'title' => 'Survey the plot',
        'description' => 'Walk the site boundary and photograph each corner.',
        'priority' => TaskPriority::High,
        'deadline' => '2026-11-20 23:59:59',
        'created_by' => $administrator->id,
    ]);
    $task->assignees()->attach($employee->id, ['assigned_by' => $administrator->id]);
    $colleague = User::factory()->employee()->create();
    $task->assignees()->attach($colleague->id, ['assigned_by' => User::factory()->admin()->create(['name' => 'Another Administrator'])->id]);

    $response = $this->actingAs($employee)->get(route('employee.tasks.index'));

    $response->assertOk();
    $response->assertSeeTextInOrder([
        'Survey the plot', 'Walk the site boundary and photograph each corner.',
        'Assigned 3 Nov 2026', 'by Shariful Abedin',
        'High', '20 Nov 2026', 'Pending',
    ]);
    $response->assertDontSeeText('Another Administrator');
});

it('shows an empty state when no tasks are assigned to the employee', function () {
    Task::factory()->assignedTo(User::factory()->employee()->create())->create(['title' => 'A colleague\'s task']);

    $response = $this->actingAs(User::factory()->employee()->create())->get(route('employee.tasks.index'));

    $response->assertOk();
    $response->assertSeeText('No tasks assigned to you yet');
    $response->assertDontSeeText('A colleague\'s task');
});

it('filters the employee\'s own tasks by status and pages through them', function () {
    $employee = User::factory()->employee()->create();
    Task::factory()->count(16)->status(TaskStatus::InProgress)->assignedTo($employee)->create();
    Task::factory()->status(TaskStatus::Pending)->assignedTo($employee)->create(['title' => 'Still pending']);
    Task::factory()->status(TaskStatus::InProgress)->assignedTo(User::factory()->employee()->create())->create(['title' => 'A colleague\'s task']);

    $firstPage = $this->actingAs($employee)->get(route('employee.tasks.index', ['status' => 'in_progress']));
    $secondPage = $this->actingAs($employee)->get(route('employee.tasks.index', ['status' => 'in_progress', 'page' => 2]));

    $firstPage->assertOk();
    $firstPage->assertDontSeeText(['Still pending', 'A colleague\'s task']);
    $firstPage->assertSee('status=in_progress&amp;page=2', escape: false);
    $taskLink = '#href="'.preg_quote(url('/employee/tasks'), '#').'/\d+"#';
    expect(preg_match_all($taskLink, $firstPage->getContent()))->toBe(15)
        ->and(preg_match_all($taskLink, $secondPage->getContent()))->toBe(1);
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
