<?php

/*
 * Tests for App\Actions\Fortify\UpdateUserPassword: a signed-in user changing
 * their own password.
 *
 * Run: php artisan test tests/Feature/Actions/Fortify/UpdateUserPasswordTest.php
 */

use App\Actions\Fortify\UpdateUserPassword;
use App\Enums\AuditEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

/**
 * Run the password change and return its validation errors (empty when it passed).
 *
 * @param  array<string, string>  $input
 * @return array<string, array<int, string>>
 */
function updatePasswordErrors(User $user, array $input): array
{
    try {
        app(UpdateUserPassword::class)->update($user, $input);

        return [];
    } catch (ValidationException $exception) {
        return $exception->errors();
    }
}

describe('UpdateUserPassword::update', function () {
    // Expected: the error "Your new password must be different from your current password."
    it('refuses a new password identical to the current one', function () {
        $user = User::factory()->employee()->create(['password' => Hash::make('Curr3nt-Passw0rd!')]);
        $this->actingAs($user);

        $errors = updatePasswordErrors($user, [
            'current_password' => 'Curr3nt-Passw0rd!',
            'password' => 'Curr3nt-Passw0rd!',
            'password_confirmation' => 'Curr3nt-Passw0rd!',
        ]);

        expect($errors['password'] ?? [])->toContain('Your new password must be different from your current password.');
    });

    // Expected: a weak new password is refused, the old password still works and no "password changed" audit entry is written.
    it('refuses a weak new password even with the correct current password, and writes no audit entry', function () {
        $user = User::factory()->employee()->create();
        $this->actingAs($user);

        $errors = updatePasswordErrors($user, [
            'current_password' => 'password',
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ]);

        expect($errors)->toHaveKey('password')
            ->and(Hash::check('password', $user->fresh()->password))->toBeTrue();
        $this->assertDatabaseMissing('activity_logs', ['event' => AuditEvent::PasswordChanged->value]);
    });

    // Expected: the errors are reported in the "updatePassword" error bag, for both fields.
    it('reports its errors in the updatePassword error bag', function () {
        $user = User::factory()->employee()->create();
        $this->actingAs($user);

        try {
            app(UpdateUserPassword::class)->update($user, ['current_password' => 'wrong', 'password' => '', 'password_confirmation' => '']);
            $this->fail('An invalid password change was accepted.');
        } catch (ValidationException $exception) {
            expect($exception->errorBag)->toBe('updatePassword')
                ->and($exception->errors())->toHaveKeys(['current_password', 'password']);
        }
    });
});
