<?php

use App\Enums\AuditEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('asks an account with a temporary password to choose its own', function () {
    $user = User::factory()->employee()->withTemporaryPassword()->create();

    $response = $this->actingAs($user)->get(route('password.change'));

    $response->assertOk();
    $response->assertSeeText('Choose a new password');
    $response->assertSee('action="'.route('user-password.update').'"', escape: false);
});

it('lets any signed-in user change their password voluntarily', function () {
    $user = User::factory()->employee()->create();

    $response = $this->actingAs($user)->get(route('password.change'));

    $response->assertOk();
    $response->assertSeeText('Change your password');
});

it('replaces the temporary password and lifts the password change requirement', function () {
    $user = User::factory()->employee()->withTemporaryPassword()->create();

    $response = $this->actingAs($user)->from(route('password.change'))->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'N3w-Secure-Passw0rd!',
        'password_confirmation' => 'N3w-Secure-Passw0rd!',
    ]);

    $response->assertRedirect(route('password.change'));
    $response->assertSessionHas('status', 'password-updated');

    $user->refresh();
    expect(Hash::check('N3w-Secure-Passw0rd!', $user->password))->toBeTrue()
        ->and($user->mustChangePassword())->toBeFalse();
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::PasswordChanged->value, 'user_id' => $user->id]);
});

it('keeps the session that changed the password signed in', function () {
    $user = User::factory()->employee()->create();
    $this->actingAs($user)->get(route('password.change'))->assertOk();

    $this->from(route('password.change'))->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'N3w-Secure-Passw0rd!',
        'password_confirmation' => 'N3w-Secure-Passw0rd!',
    ]);

    $this->get(route('employee.dashboard'))->assertOk();
    $this->assertAuthenticatedAs($user);
});

it('rejects a wrong current password and keeps the old one', function () {
    $user = User::factory()->employee()->withTemporaryPassword()->create();

    $response = $this->actingAs($user)->from(route('password.change'))->put(route('user-password.update'), [
        'current_password' => 'not-my-password',
        'password' => 'N3w-Secure-Passw0rd!',
        'password_confirmation' => 'N3w-Secure-Passw0rd!',
    ]);

    $response->assertSessionHasErrorsIn('updatePassword', ['current_password' => 'The provided password does not match your current password.']);

    $user->refresh();
    expect(Hash::check('password', $user->password))->toBeTrue()
        ->and($user->mustChangePassword())->toBeTrue();
});
