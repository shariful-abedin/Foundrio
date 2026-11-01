<?php

use App\Enums\AuditEvent;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\FinancialTransaction;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * @return array<string, mixed>
 */
function newProjectInput(array $overrides = []): array
{
    return [
        'name' => 'Gulshan Lakeview Residence',
        'client' => 'Rahman Holdings',
        'category' => 'residential',
        'status' => 'in_design',
        'location' => 'Gulshan, Dhaka',
        'summary' => 'A nine-storey family residence.',
        'description' => 'Full architectural and structural design.',
        'start_date' => '2026-11-01',
        'due_date' => '2027-06-30',
        'budget' => '45000000.50',
        ...$overrides,
    ];
}

it('creates a project the administrator is responsible for, with a team of their employees', function () {
    $administrator = User::factory()->admin()->create();
    $members = User::factory()->count(2)->managedBy($administrator)->create();

    $response = $this->actingAs($administrator)->post(route('admin.projects.store'), newProjectInput(['member_ids' => $members->pluck('id')->all()]));

    $project = Project::query()->sole();
    $response->assertRedirect(route('admin.projects.show', $project));
    expect($project)
        ->manager_id->toBe($administrator->id)
        ->slug->toBe('gulshan-lakeview-residence')
        ->status->toBe(ProjectStatus::InDesign)
        ->budget->toBe('45000000.50')
        ->is_published->toBeFalse()
        ->and($project->members->pluck('id')->sort()->values()->all())->toBe($members->pluck('id')->sort()->values()->all());
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::ProjectCreated->value, 'subject_id' => $project->id]);
});

it('refuses team members and responsible administrators an administrator may not choose', function (Closure $input, string $field) {
    $administrator = User::factory()->admin()->create();

    $response = $this->actingAs($administrator)->post(route('admin.projects.store'), newProjectInput($input()));

    $response->assertSessionHasErrors($field);
    expect(Project::query()->count())->toBe(0);
})->with([
    'another administrator\'s employee' => [fn () => ['member_ids' => [User::factory()->managedBy(User::factory()->admin()->create())->create()->id]], 'member_ids.0'],
    'another responsible administrator' => [fn () => ['manager_id' => User::factory()->admin()->create()->id], 'manager_id'],
]);

it('validates the schedule', function () {
    $response = $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.projects.store'), newProjectInput(['start_date' => '2027-01-01', 'due_date' => '2026-12-01']));

    $response->assertSessionHasErrors(['due_date' => 'The due date cannot be before the start date.']);
});

it('shows progress from the project\'s finished tasks', function () {
    $administrator = User::factory()->admin()->create();
    $project = Project::factory()->managedBy($administrator)->create();
    Task::factory()->count(3)->create(['project_id' => $project->id]);
    Task::factory()->status(TaskStatus::Completed)->create(['project_id' => $project->id]);

    $response = $this->actingAs($administrator)->get(route('admin.projects.show', $project));

    $response->assertOk();
    $response->assertSeeTextInOrder(['Progress', '25%', '1 of 4 tasks completed']);
});

it('shows project finances to super administrators only', function () {
    $administrator = User::factory()->admin()->create();
    $project = Project::factory()->managedBy($administrator)->create();
    FinancialTransaction::factory()->revenue(500000)->create(['project_id' => $project->id]);

    $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.projects.show', $project))
        ->assertSeeText('Project finances')->assertSeeText('BDT 500,000.00');
    $this->actingAs($administrator)->get(route('admin.projects.show', $project))
        ->assertDontSeeText('Project finances')->assertDontSeeText('BDT 500,000.00');
});

it('lists only the projects an administrator is responsible for', function () {
    $administrator = User::factory()->admin()->create();
    Project::factory()->managedBy($administrator)->create(['name' => 'My Project']);
    Project::factory()->managedBy(User::factory()->admin()->create())->create(['name' => 'Their Project']);

    $this->actingAs($administrator)->get(route('admin.projects.index'))
        ->assertSeeText('My Project')->assertDontSeeText('Their Project');
});

it('reports another administrator\'s project as not found', function () {
    $project = Project::factory()->managedBy(User::factory()->admin()->create())->create();
    $administrator = User::factory()->admin()->create();

    $this->actingAs($administrator)->get(route('admin.projects.show', $project))->assertNotFound();
    $this->actingAs($administrator)->put(route('admin.projects.update', $project), newProjectInput())->assertNotFound();
    expect($project->fresh()->name)->not->toBe('Gulshan Lakeview Residence');
});

it('records the completion date when a project is marked completed', function () {
    $this->freezeTime();
    $administrator = User::factory()->admin()->create();
    $project = Project::factory()->managedBy($administrator)->create();

    $this->actingAs($administrator)->put(route('admin.projects.update', $project), newProjectInput(['status' => 'completed']))
        ->assertRedirect(route('admin.projects.show', $project));

    expect($project->fresh())->status->toBe(ProjectStatus::Completed)
        ->completion_date->toDateString()->toBe(now()->toDateString());
});

it('posts a project update', function () {
    $administrator = User::factory()->admin()->create();
    $project = Project::factory()->managedBy($administrator)->create();

    $this->actingAs($administrator)->post(route('admin.projects.updates.store', $project), ['body' => 'Foundation work completed.'])
        ->assertRedirect(route('admin.projects.show', $project).'#updates');

    $this->actingAs($administrator)->get(route('admin.projects.show', $project))->assertSeeText('Foundation work completed.');
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::ProjectUpdatePosted->value, 'subject_id' => $project->id]);
});

it('lets a super administrator delete a project once confirmed', function () {
    $project = Project::factory()->create();

    $this->actingAs(User::factory()->superAdmin()->create())->delete(route('admin.projects.destroy', $project), ['confirm_deletion' => '1'])
        ->assertRedirect(route('admin.projects.index'));

    expect($project->fresh()->trashed())->toBeTrue();
});
