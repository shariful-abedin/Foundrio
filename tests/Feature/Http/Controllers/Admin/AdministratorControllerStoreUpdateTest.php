<?php

/*
 * Tests for App\Http\Controllers\Admin\AdministratorController: saving a new
 * administrator (store) and saving changes to one (update), through real
 * requests to the admin panel.
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Admin/AdministratorControllerStoreUpdateTest.php
 */

use App\Enums\AuditEvent;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('AdministratorController::store', function () {
    // Expected: the new account is saved with a lower-case email, the audit entry records that email, and the
    // page says to share the temporary password privately.
    it('saves the account with a tidied email address and explains the next step', function () {
        $superAdmin = User::factory()->superAdmin()->create();

        $response = $this->actingAs($superAdmin)->post(route('admin.admins.store'), [
            'name' => 'Nusrat Jahan',
            'email' => ' Nusrat@Example.COM ',
            'password' => 'Temp0rary!Pass#',
            'password_confirmation' => 'Temp0rary!Pass#',
        ]);

        $administrator = User::query()->where('email', 'nusrat@example.com')->sole();
        $response->assertSessionHas('status', 'Nusrat Jahan’s account was created. Share the temporary password with them privately; they must choose their own password when they first sign in.');
        expect(ActivityLog::where('event', AuditEvent::AdminCreated)->sole()->properties)->toBe(['email' => 'nusrat@example.com'])
            ->and($administrator->is_active)->toBeTrue();
    });

    // Expected: an administrator trying to create another administrator gets 403 and no account is created.
    it('refuses an administrator and creates nothing', function () {
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.admins.store'), [
            'name' => 'Intruder',
            'email' => 'intruder@example.com',
            'password' => 'Temp0rary!Pass#',
            'password_confirmation' => 'Temp0rary!Pass#',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'intruder@example.com']);
    });
});

describe('AdministratorController::update', function () {
    // Expected: only the name and email change; a role, password or status sent with the form is ignored.
    it('changes only the name and email, whatever else is sent', function () {
        $administrator = User::factory()->admin()->create();
        $passwordHash = $administrator->password;

        $this->actingAs(User::factory()->superAdmin()->create())->put(route('admin.admins.update', $administrator), [
            'name' => 'Rajin Ahmed',
            'email' => 'rajin@foundrio.test',
            'role' => 'super_admin',
            'password' => 'N3w-Secure-Passw0rd!',
            'is_active' => '0',
        ])->assertRedirect(route('admin.admins.show', $administrator));

        expect($administrator->fresh())
            ->name->toBe('Rajin Ahmed')
            ->email->toBe('rajin@foundrio.test')
            ->role->toBe(UserRole::Admin)
            ->password->toBe($passwordHash)
            ->is_active->toBeTrue();
    });

    // Expected: the change is audited as AdminUpdated by the super administrator, and the page says "Administrator details saved."
    it('audits the change and confirms it', function () {
        $superAdmin = User::factory()->superAdmin()->create();
        $administrator = User::factory()->admin()->create();

        $this->actingAs($superAdmin)->put(route('admin.admins.update', $administrator), ['name' => 'Rajin Ahmed', 'email' => $administrator->email])
            ->assertSessionHas('status', 'Administrator details saved.');

        expect(ActivityLog::where('event', AuditEvent::AdminUpdated)->sole())
            ->user_id->toBe($superAdmin->id)
            ->subject_id->toBe($administrator->id);
    });
});
