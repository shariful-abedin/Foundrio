<?php

use App\Enums\AuditEvent;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->administrator = User::factory()->admin()->create();
    $this->employee = User::factory()->managedBy($this->administrator)->create();
    $this->task = Task::factory()->assignedTo($this->employee)->create(['created_by' => $this->administrator->id, 'title' => 'Lobby lighting layout']);
});

it('lets the employee complete their task, and the administrator and super administrator see it', function () {
    Notification::fake();
    $this->freezeTime();

    $this->actingAs($this->employee)->patch(route('workspace.tasks.status', $this->task), ['status' => 'in_progress']);
    $response = $this->actingAs($this->employee)->patch(route('workspace.tasks.status', $this->task), ['status' => 'completed']);

    $response->assertRedirect(route('employee.tasks.show', $this->task));
    expect($this->task->fresh())
        ->status->toBe(TaskStatus::Completed)
        ->started_at->not->toBeNull()
        ->completed_at->toDateTimeString()->toBe(now()->toDateTimeString());
    Notification::assertSentTo($this->administrator, TaskStatusChanged::class);
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::TaskStatusChanged->value, 'user_id' => $this->employee->id]);

    $this->actingAs($this->administrator)->get(route('admin.tasks.index'))->assertSeeTextInOrder(['Lobby lighting layout', 'Completed']);
    $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.tasks.show', $this->task))->assertSeeText('Completed');
});

it('only offers an employee the pending, in progress and completed statuses', function (string $status) {
    $response = $this->actingAs($this->employee)->patch(route('workspace.tasks.status', $this->task), ['status' => $status]);

    $response->assertSessionHasErrors('status');
    expect($this->task->fresh()->status)->toBe(TaskStatus::Pending);
})->with(['approved', 'revision_required', 'pending']);

it('lets the administrator approve completed work, which then locks it for the employee', function () {
    $this->task->forceFill(['status' => TaskStatus::Completed, 'completed_at' => now()])->save();

    $this->actingAs($this->administrator)->patch(route('workspace.tasks.status', $this->task), ['status' => 'approved'])
        ->assertRedirect(route('admin.tasks.show', $this->task));

    expect($this->task->fresh())->status->toBe(TaskStatus::Approved)->approved_by->toBe($this->administrator->id);
    $this->actingAs($this->employee)->patch(route('workspace.tasks.status', $this->task), ['status' => 'in_progress'])->assertForbidden();
});

it('clears the completion date when a finished task is reopened', function () {
    $this->task->forceFill(['status' => TaskStatus::Completed, 'completed_at' => now()])->save();

    $this->actingAs($this->administrator)->patch(route('workspace.tasks.status', $this->task), ['status' => 'revision_required']);

    expect($this->task->fresh())->status->toBe(TaskStatus::RevisionRequired)->completed_at->toBeNull();
});

it('reports another employee\'s task as not found', function () {
    $response = $this->actingAs(User::factory()->employee()->create())->patch(route('workspace.tasks.status', $this->task), ['status' => 'completed']);

    $response->assertNotFound();
    expect($this->task->fresh()->status)->toBe(TaskStatus::Pending);
});
