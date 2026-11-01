<?php

use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists the user\'s notifications with an unread count in the sidebar', function () {
    $employee = User::factory()->employee()->create();
    $task = Task::factory()->create(['title' => 'Check rebar spacing']);
    $employee->notify(new TaskAssigned($task, $task->creator));

    $response = $this->actingAs($employee)->get(route('workspace.notifications.index'));

    $response->assertOk();
    $response->assertSeeText('New task assigned');
    $response->assertSeeText('Check rebar spacing');
    $response->assertSeeText('1 unread notification');
});

it('marks a notification as read and opens the task in the recipient\'s own area', function () {
    $employee = User::factory()->employee()->create();
    $task = Task::factory()->assignedTo($employee)->create();
    $employee->notify(new TaskAssigned($task, $task->creator));
    $notification = $employee->notifications()->sole();

    $response = $this->actingAs($employee)->get(route('workspace.notifications.show', $notification->id));

    $response->assertRedirect(route('employee.tasks.show', $task));
    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('marks all notifications as read', function () {
    $employee = User::factory()->employee()->create();
    $task = Task::factory()->create();
    $employee->notify(new TaskAssigned($task, $task->creator));
    $employee->notify(new TaskAssigned($task, $task->creator));

    $this->actingAs($employee)->post(route('workspace.notifications.read'))->assertRedirect(route('workspace.notifications.index'));

    expect($employee->unreadNotifications()->count())->toBe(0);
});

it('reports another user\'s notification as not found', function () {
    $owner = User::factory()->employee()->create();
    $task = Task::factory()->create();
    $owner->notify(new TaskAssigned($task, $task->creator));

    $this->actingAs(User::factory()->employee()->create())
        ->get(route('workspace.notifications.show', $owner->notifications()->sole()->id))
        ->assertNotFound();
});
