<?php

/*
 * Tests for App\Actions\Fortify\ResetUserPassword: saving a new password chosen
 * after the emailed reset code was accepted.
 *
 * Run: php artisan test tests/Feature/Actions/Fortify/ResetUserPasswordTest.php
 */

use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

/**
 * Run the reset and return its validation errors (empty when it passed).
 *
 * @param  array<string, string>  $input
 * @return array<string, array<int, string>>
 */
function resetPasswordErrors(User $user, array $input): array
{
    try {
        (new ResetUserPassword)->reset($user, $input);

        return [];
    } catch (ValidationException $exception) {
        return $exception->errors();
    }
}

describe('ResetUserPassword::reset', function () {
    // Expected: a password that breaks the policy is refused, and the old password, remember token and "must change" flag stay as they were.
    it('refuses a password that breaks the password rules and keeps every credential as it was', function (string $password) {
        $user = User::factory()->employee()->withTemporaryPassword()->create();
        $rememberToken = $user->remember_token;

        $errors = resetPasswordErrors($user, ['password' => $password, 'password_confirmation' => $password]);

        $user->refresh();
        expect($errors)->toHaveKey('password')
            ->and(Hash::check('password', $user->password))->toBeTrue()
            ->and($user->remember_token)->toBe($rememberToken)
            ->and($user->mustChangePassword())->toBeTrue();
    })->with([
        'too short' => 'Ab1!short',
        'no symbol' => 'NoSymbolsHere123',
        'no upper case' => 'all-lower-case-1!',
        'no number' => 'No-Numbers-Here!!',
    ]);

    // Expected: the error "The password field confirmation does not match." and the old password still works.
    it('refuses a password whose confirmation does not match', function () {
        $user = User::factory()->employee()->create();

        $errors = resetPasswordErrors($user, ['password' => 'N3w-Secure-Passw0rd!', 'password_confirmation' => 'N3w-Secure-Passw0rd?']);

        expect($errors['password'] ?? [])->toContain('The password field confirmation does not match.')
            ->and(Hash::check('password', $user->fresh()->password))->toBeTrue();
    });

    // Expected: after a successful reset only the new password works and the temporary-password requirement is lifted.
    it('makes the old password stop working once the reset succeeds', function () {
        $user = User::factory()->employee()->withTemporaryPassword()->create();

        (new ResetUserPassword)->reset($user, [
            'password' => 'N3w-Secure-Passw0rd!',
            'password_confirmation' => 'N3w-Secure-Passw0rd!',
        ]);

        $user->refresh();
        expect(Hash::check('password', $user->password))->toBeFalse()
            ->and(Hash::check('N3w-Secure-Passw0rd!', $user->password))->toBeTrue()
            ->and($user->mustChangePassword())->toBeFalse();
    });
});
