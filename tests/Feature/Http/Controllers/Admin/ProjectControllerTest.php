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

/*
 * Phase 2 (Group 1) tests: one describe block per application method.
 * Run only these: php artisan test tests/Feature/Http/Controllers/Admin/ProjectControllerTest.php --filter="ProjectController::"
 */
describe('ProjectController::create', function () {
    // Expected: the team list holds only the admin's own active employee; no manager
    // list.
    it('offers an administrator only their own active employees and no manager choice', function () {
        $administrator = User::factory()->admin()->create();
        $ownEmployee = User::factory()->managedBy($administrator)->create();
        User::factory()->managedBy($administrator)->inactive()->create();
        User::factory()->managedBy(User::factory()->admin()->create())->create();

        $this->actingAs($administrator)->get(route('admin.projects.create'))
            ->assertOk()
            ->assertViewHas('managers', [])
            ->assertViewHas('employees', fn ($employees): bool => $employees->pluck('id')->all() === [$ownEmployee->id]);
    });

    // Expected: the super admin sees the manager list; an employee gets 403.
    it('lets the super administrator choose the responsible administrator, and refuses employees', function () {
        $administrator = User::factory()->admin()->create(['name' => 'Rajin Ahmed']);

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.projects.create'))
            ->assertOk()
            ->assertViewHas('managers', [$administrator->id => 'Rajin Ahmed']);
        $this->actingAs(User::factory()->employee()->create())->get(route('admin.projects.create'))->assertForbidden();
    });
});

describe('ProjectController::edit', function () {
    // Expected: a deactivated member is still listed on the edit form.
    it('keeps current team members on the form even after they stop being selectable', function () {
        $administrator = User::factory()->admin()->create();
        $project = Project::factory()->managedBy($administrator)->create();
        $departed = User::factory()->managedBy($administrator)->inactive()->create();
        $project->members()->attach($departed->id, ['assigned_by' => $administrator->id]);

        $this->actingAs($administrator)->get(route('admin.projects.edit', $project))
            ->assertOk()
            ->assertViewHas('project', fn (Project $shown): bool => $shown->is($project))
            ->assertViewHas('employees', fn ($employees): bool => $employees->contains('id', $departed->id));
    });

    // Expected: 404 Not Found.
    it('hides the edit form of another administrator\'s project as not found', function () {
        $project = Project::factory()->managedBy(User::factory()->admin()->create())->create();

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.projects.edit', $project))->assertNotFound();
    });
});

describe('ProjectController::recordCompletion (private, via store and update)', function () {
    // Expected: the completion date stays 2026-01-15.
    it('keeps the original completion date when a completed project is saved again', function () {
        $administrator = User::factory()->admin()->create();
        $project = Project::factory()->managedBy($administrator)->status(ProjectStatus::Completed)->create(['completion_date' => '2026-01-15']);

        $this->actingAs($administrator)->put(route('admin.projects.update', $project), newProjectInput(['status' => 'completed']))
            ->assertRedirect(route('admin.projects.show', $project));

        expect($project->fresh()->completion_date->toDateString())->toBe('2026-01-15');
    });

    // Expected: today's date for the completed project; null for the ongoing one.
    it('sets a completion date when a project is created as completed, and none for an ongoing one', function () {
        $this->freezeTime();
        $administrator = User::factory()->admin()->create();

        $this->actingAs($administrator)->post(route('admin.projects.store'), newProjectInput(['name' => 'Finished Tower', 'status' => 'completed']));
        $this->actingAs($administrator)->post(route('admin.projects.store'), newProjectInput(['name' => 'Rising Tower', 'status' => 'under_construction']));

        expect(Project::where('name', 'Finished Tower')->sole()->completion_date->toDateString())->toBe(now()->toDateString())
            ->and(Project::where('name', 'Rising Tower')->sole()->completion_date)->toBeNull();
    });
});
