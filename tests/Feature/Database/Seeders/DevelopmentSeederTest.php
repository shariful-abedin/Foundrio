<?php

use App\Enums\UserRole;
use App\Models\FinancialTransaction;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('seeds a demo company whose accounts use the configured password', function () {
    config(['auth.dev_seed_password' => 'Dem0!Company#Pass']);

    $this->seed(DevelopmentSeeder::class);

    $superAdmin = User::query()->where('email', DevelopmentSeeder::SUPER_ADMIN_EMAIL)->sole();
    expect($superAdmin->role)->toBe(UserRole::SuperAdmin)
        ->and(Hash::check('Dem0!Company#Pass', $superAdmin->password))->toBeTrue()
        ->and(User::query()->admins()->count())->toBe(2)
        ->and(User::query()->employees()->count())->toBe(6)
        ->and(Project::query()->count())->toBe(5)
        ->and(Task::query()->count())->toBe(36)
        ->and(Task::query()->overdue()->count())->toBeGreaterThan(0)
        ->and(FinancialTransaction::query()->count())->toBe(84);
});

it('does not run without a strong password', function (?string $password) {
    config(['auth.dev_seed_password' => $password]);

    $this->artisan('db:seed', ['--class' => DevelopmentSeeder::class])
        ->expectsOutputToContain('Set DEV_SEED_PASSWORD in .env to a strong password')
        ->assertSuccessful();

    $this->assertDatabaseCount('users', 0);
})->with([null, '', 'password']);

it('does not run outside the local and testing environments', function () {
    config(['auth.dev_seed_password' => 'Dem0!Company#Pass']);
    app()['env'] = 'production';

    $this->artisan('db:seed', ['--class' => DevelopmentSeeder::class, '--force' => true])
        ->expectsOutputToContain('only runs in the local and testing environments')
        ->assertSuccessful();

    $this->assertDatabaseCount('users', 0);
});
