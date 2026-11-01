<?php

use App\Enums\AuditEvent;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lets a super administrator create an administrator with a temporary password', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $response = $this->actingAs($superAdmin)->post(route('admin.admins.store'), [
        'name' => 'Nusrat Jahan',
        'email' => 'nusrat@example.com',
        'password' => 'Temp0rary!Pass#',
        'password_confirmation' => 'Temp0rary!Pass#',
        'role' => 'super_admin',
    ]);

    $administrator = User::query()->where('email', 'nusrat@example.com')->sole();
    $response->assertRedirect(route('admin.admins.show', $administrator));
    expect($administrator->role)->toBe(UserRole::Admin)
        ->and($administrator->mustChangePassword())->toBeTrue();
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::AdminCreated->value, 'user_id' => $superAdmin->id]);
});

it('lists administrators with how many employees, projects and tasks each manages', function () {
    $administrator = User::factory()->admin()->create(['name' => 'Tanvir Ahmed']);
    User::factory()->count(2)->managedBy($administrator)->create();
    Project::factory()->managedBy($administrator)->create();

    $response = $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.admins.index'));

    $response->assertOk();
    $response->assertSeeTextInOrder(['Tanvir Ahmed', '2', '1', '0', 'Never', 'Active']);
});

it('shows which employees and projects an administrator manages and what they have done', function () {
    $administrator = User::factory()->admin()->create();
    User::factory()->managedBy($administrator)->create(['name' => 'Managed Employee']);
    Project::factory()->managedBy($administrator)->create(['name' => 'Managed Project']);
    ActivityLog::query()->create(['user_id' => $administrator->id, 'event' => AuditEvent::TaskCreated, 'description' => 'Created task T-0099']);

    $response = $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.admins.show', $administrator));

    $response->assertOk();
    $response->assertSeeText('Managed Employee');
    $response->assertSeeText('Managed Project');
    $response->assertSeeText('Created task T-0099');
});

it('edits and deactivates an administrator', function () {
    $administrator = User::factory()->admin()->create();
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)->put(route('admin.admins.update', $administrator), ['name' => 'New Name', 'email' => 'new@example.com'])
        ->assertRedirect(route('admin.admins.show', $administrator));
    $this->actingAs($superAdmin)->patch(route('admin.admins.status', $administrator), ['is_active' => '0']);

    expect($administrator->fresh())
        ->name->toBe('New Name')
        ->email->toBe('new@example.com')
        ->is_active->toBeFalse()
        ->role->toBe(UserRole::Admin);
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::AdminDeactivated->value, 'subject_id' => $administrator->id]);
});
