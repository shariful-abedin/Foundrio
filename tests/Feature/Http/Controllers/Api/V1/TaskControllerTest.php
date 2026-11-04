<?php

use App\Enums\AuditEvent;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-11-04 10:00:00');
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function apiTaskInput(User $assignee, array $overrides = []): array
{
    return [
        'title' => 'Draw the site plan',
        'description' => 'Survey the plot and draw the site plan at 1:200.',
        'priority' => 'high',
        'assignee_ids' => [$assignee->id],
        'deadline' => '2026-11-20',
        ...$overrides,
    ];
}

describe('store', function () {
    it('creates a task', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();

        $response = $this->actingAs($administrator)->postJson(route('api.v1.tasks.store'), apiTaskInput($employee));

        $task = Task::query()->sole();
        $response->assertCreated()
            ->assertJsonPath('data.id', $task->id)
            ->assertJsonPath('data.reference', $task->reference())
            ->assertJsonPath('data.title', 'Draw the site plan')
            ->assertJsonPath('data.description', 'Survey the plot and draw the site plan at 1:200.')
            ->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.assignees.0.id', $employee->id)
            ->assertJsonPath('data.created_by.id', $administrator->id);
        $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::TaskCreated->value, 'subject_id' => $task->id]);
    });

    it('requires a title, a description and a priority', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();

        $response = $this->actingAs($administrator)->postJson(route('api.v1.tasks.store'), apiTaskInput($employee, ['title' => '', 'description' => '', 'priority' => '']));

        $response->assertUnprocessable()->assertJsonValidationErrors(['title', 'description', 'priority']);
        $this->assertDatabaseEmpty('tasks');
    });

    it('rejects invalid task details', function (array $input, string $field) {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();

        $this->actingAs($administrator)->postJson(route('api.v1.tasks.store'), apiTaskInput($employee, $input))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field]);
        $this->assertDatabaseEmpty('tasks');
    })->with([
        'unknown priority' => [['priority' => 'whenever'], 'priority'],
        'title over 200 characters' => [['title' => str_repeat('a', 201)], 'title'],
        'description over 5,000 characters' => [['description' => str_repeat('a', 5001)], 'description'],
    ]);

    it('accepts every priority level', function (string $priority) {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();

        $this->actingAs($administrator)->postJson(route('api.v1.tasks.store'), apiTaskInput($employee, ['priority' => $priority]))
            ->assertCreated()
            ->assertJsonPath('data.priority', $priority);
    })->with(['low', 'medium', 'high', 'critical']);
});

describe('show, update and destroy', function () {
    it('returns a task', function () {
        $administrator = User::factory()->admin()->create();
        $task = Task::factory()->assignedTo(User::factory()->managedBy($administrator)->create())->create(['title' => 'Check the drawings']);

        $this->actingAs($administrator)->getJson(route('api.v1.tasks.show', $task))
            ->assertOk()
            ->assertJsonPath('data.id', $task->id)
            ->assertJsonPath('data.title', 'Check the drawings');
    });

    it('updates a task', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $task = Task::factory()->assignedTo($employee)->create();

        $response = $this->actingAs($administrator)->putJson(route('api.v1.tasks.update', $task), apiTaskInput($employee, [
            'title' => 'Revised site plan',
            'description' => 'Redraw the site plan with the new setbacks.',
            'priority' => 'low',
        ]));

        $response->assertOk()
            ->assertJsonPath('data.title', 'Revised site plan')
            ->assertJsonPath('data.priority', 'low');
        expect($task->fresh())->title->toBe('Revised site plan')->description->toBe('Redraw the site plan with the new setbacks.');
        $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::TaskUpdated->value, 'subject_id' => $task->id]);
    });

    it('validates the details when updating', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $task = Task::factory()->assignedTo($employee)->create(['title' => 'Original title']);

        $this->actingAs($administrator)->putJson(route('api.v1.tasks.update', $task), apiTaskInput($employee, ['title' => '', 'priority' => 'whenever']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'priority']);
        expect($task->fresh()->title)->toBe('Original title');
    });

    it('deletes a task, keeping it on record, and then reports it as not found', function () {
        $administrator = User::factory()->admin()->create();
        $task = Task::factory()->assignedTo(User::factory()->managedBy($administrator)->create())->create();

        $this->actingAs($administrator)->deleteJson(route('api.v1.tasks.destroy', $task))->assertNoContent();

        expect($task->fresh()->trashed())->toBeTrue();
        $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::TaskDeleted->value, 'subject_id' => $task->id]);
        $this->actingAs($administrator)->getJson(route('api.v1.tasks.show', $task))->assertNotFound();
    });

    it('reports another administrator\'s task as not found to every action and leaves it unchanged', function () {
        $task = Task::factory()->assignedTo(User::factory()->managedBy(User::factory()->admin()->create())->create())->create(['title' => 'Not mine']);
        $administrator = User::factory()->admin()->create();
        $myEmployee = User::factory()->managedBy($administrator)->create();

        $this->actingAs($administrator)->getJson(route('api.v1.tasks.show', $task))->assertNotFound()->assertExactJson(['message' => 'Not found.']);
        $this->actingAs($administrator)->putJson(route('api.v1.tasks.update', $task), apiTaskInput($myEmployee))->assertNotFound();
        $this->actingAs($administrator)->deleteJson(route('api.v1.tasks.destroy', $task))->assertNotFound();

        expect($task->fresh())->title->toBe('Not mine')->trashed()->toBeFalse();
    });

    it('reports a task that does not exist as not found', function () {
        $this->actingAs(User::factory()->admin()->create())->getJson('/api/v1/tasks/99999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Not found.']);
    });
});
