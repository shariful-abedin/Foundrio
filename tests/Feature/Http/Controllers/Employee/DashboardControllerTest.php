<?php

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the employee how much of their own work is done', function () {
    $employee = User::factory()->employee()->create();
    Task::factory()->status(TaskStatus::Completed)->assignedTo($employee)->create();
    Task::factory()->status(TaskStatus::Approved)->assignedTo($employee)->create();
    Task::factory()->status(TaskStatus::InProgress)->assignedTo($employee)->create();
    Task::factory()->assignedTo($employee)->create();
    Task::factory()->status(TaskStatus::Completed)->assignedTo(User::factory()->employee()->create())->create();

    $response = $this->actingAs($employee)->get(route('employee.dashboard'));

    $response->assertOk();
    $response->assertSeeTextInOrder(['My progress', '50%', '2 of 4 tasks done', '1 in progress · 0 overdue']);
    $response->assertSee('value="50"', false);
});

it('shows no progress before any task is assigned', function () {
    $response = $this->actingAs(User::factory()->employee()->create())->get(route('employee.dashboard'));

    $response->assertOk();
    $response->assertSeeTextInOrder(['My progress', '0%', 'No tasks assigned yet']);
});

it('shows employees only their own menu, without any admin management links', function () {
    $response = $this->actingAs(User::factory()->employee()->create())->get(route('employee.dashboard'));

    $response->assertSee(route('employee.tasks.index'));
    $response->assertSee(route('workspace.profile.show'));
    foreach (['admin.dashboard', 'admin.employees.index', 'admin.projects.index', 'admin.tasks.index', 'admin.reports.index', 'admin.inquiries.index'] as $adminRoute) {
        $response->assertDontSee(route($adminRoute).'"', false);
    }
});
