<?php

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\DemoPresentationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['auth.dev_seed_password' => 'Dem0!Company#Pass']);
});

function rajin(): User
{
    return User::factory()->admin()->create(['name' => 'Rajin', 'email' => DemoPresentationSeeder::ADMIN_EMAIL]);
}

it('gives Rajin five active employees whose task completion is between 40% and 60%', function () {
    $rajin = rajin();

    $this->seed(DemoPresentationSeeder::class);

    $employees = User::query()->managedBy($rajin)->employees()->with('employeeProfile')->withTaskStatistics()->orderBy('name')->get();

    expect($employees->pluck('email')->all())->toBe(['arif@foundrio.test', 'fahim@foundrio.test', 'mahmud@foundrio.test', 'samiul@foundrio.test', 'tanvir@foundrio.test'])
        ->and($employees->every(fn (User $employee): bool => $employee->is_active && $employee->employeeProfile->managed_by === $rajin->id))->toBeTrue()
        ->and($employees->every(fn (User $employee): bool => Hash::check('Dem0!Company#Pass', $employee->password)))->toBeTrue()
        ->and($employees->every(fn (User $employee): bool => ! $employee->mustChangePassword()))->toBeTrue()
        ->and($employees->every(fn (User $employee): bool => $employee->assigned_tasks_count >= 2))->toBeTrue()
        ->and($employees->map->completionRate()->all())->each->toBeGreaterThanOrEqual(40)->toBeLessThanOrEqual(60);
});

it('creates Rajin\'s tasks and projects through the workflow, with progress notes on open work', function () {
    $rajin = rajin();

    $this->seed(DemoPresentationSeeder::class);

    $tasks = Task::query()->with('assignees', 'submissions')->get();
    $inProgress = $tasks->where('status', TaskStatus::InProgress);

    expect($tasks)->toHaveCount(23)
        ->and($tasks->every(fn (Task $task): bool => $task->created_by === $rajin->id && $task->assignees->count() === 1 && $task->deadline->isFuture()))->toBeTrue()
        ->and($inProgress)->toHaveCount(10)
        ->and($inProgress->every(fn (Task $task): bool => (bool) preg_match('/^Progress: (4\d|5\d|60)%/', (string) $task->submissions->sole()->notes)))->toBeTrue()
        ->and(Project::query()->where('manager_id', $rajin->id)->withTaskProgress()->get()->map->progress()->all())->each->toBeGreaterThanOrEqual(40)->toBeLessThanOrEqual(60)
        ->and($rajin->unreadNotifications()->count())->toBeGreaterThan(0);

    $this->assertDatabaseHas('activity_logs', ['user_id' => $rajin->id, 'description' => 'Created employee account for Arif Hossain']);
});

it('creates nothing new when run again', function () {
    rajin();

    $this->seed(DemoPresentationSeeder::class);
    $counts = [User::query()->count(), Task::query()->count(), Project::query()->count()];

    $this->seed(DemoPresentationSeeder::class);

    expect([User::query()->count(), Task::query()->count(), Project::query()->count()])->toBe($counts);
});

it('creates nothing unless Rajin is an active administrator', function (Closure $makeRajin) {
    $makeRajin();

    $this->artisan('db:seed', ['--class' => DemoPresentationSeeder::class])
        ->expectsOutputToContain('must exist as an active Administrator')
        ->assertSuccessful();

    expect(User::query()->whereIn('email', array_column(DemoPresentationSeeder::EMPLOYEES, 'email'))->count())->toBe(0)
        ->and(Task::query()->count())->toBe(0);
})->with([
    'missing' => [fn () => null],
    'an employee' => [fn () => User::factory()->employee()->create(['email' => DemoPresentationSeeder::ADMIN_EMAIL])],
    'deactivated' => [fn () => User::factory()->admin()->inactive()->create(['email' => DemoPresentationSeeder::ADMIN_EMAIL])],
]);

it('leaves an existing account with a demo email untouched', function () {
    rajin();
    $existing = User::factory()->admin()->create(['name' => 'Someone Else', 'email' => 'samiul@foundrio.test']);

    $this->artisan('db:seed', ['--class' => DemoPresentationSeeder::class])
        ->expectsOutputToContain('samiul@foundrio.test')
        ->assertSuccessful();

    expect($existing->fresh()->name)->toBe('Someone Else')
        ->and(User::query()->employees()->count())->toBe(0)
        ->and(Task::query()->count())->toBe(0);
});

it('does not run without a strong password', function () {
    rajin();
    config(['auth.dev_seed_password' => 'password']);

    $this->artisan('db:seed', ['--class' => DemoPresentationSeeder::class])
        ->expectsOutputToContain('Set DEV_SEED_PASSWORD in .env to a strong password')
        ->assertSuccessful();

    expect(User::query()->employees()->count())->toBe(0);
});
