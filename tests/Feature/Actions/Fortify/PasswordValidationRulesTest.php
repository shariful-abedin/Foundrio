<?php

/*
 * Tests for App\Actions\Fortify\PasswordValidationRules: the password policy
 * shared by every form that sets a password (12–128 characters, upper and
 * lower case, a number and a symbol, typed twice).
 *
 * Run: php artisan test tests/Feature/Actions/Fortify/PasswordValidationRulesTest.php
 */

use App\Actions\Fortify\PasswordValidationRules;
use Illuminate\Support\Facades\Validator;

/**
 * Check a password against the shared rules, typed twice unless a different
 * confirmation is given. Returns the password errors.
 *
 * @return list<string>
 */
function passwordPolicyErrors(string $password, ?string $confirmation = null): array
{
    // passwordRules() is protected, so a small class that uses the trait exposes it.
    $rules = (new class
    {
        use PasswordValidationRules;

        /**
         * @return array<int, mixed>
         */
        public function rules(): array
        {
            return $this->passwordRules();
        }
    })->rules();

    return Validator::make(
        ['password' => $password, 'password_confirmation' => $confirmation ?? $password],
        ['password' => $rules],
    )->errors()->get('password');
}

describe('PasswordValidationRules::passwordRules (protected)', function () {
    // Expected: exactly 12 characters passes, 11 characters is refused.
    it('needs at least twelve characters', function () {
        expect(passwordPolicyErrors('Abcdefgh1!xy'))->toBe([])
            ->and(passwordPolicyErrors('Abcdefg1!xy'))->not->toBe([]);
    });

    // Expected: 128 characters passes, 129 is refused.
    it('allows at most 128 characters', function () {
        $base = 'Aa1!';

        expect(passwordPolicyErrors($base.str_repeat('x', 124)))->toBe([])
            ->and(passwordPolicyErrors($base.str_repeat('x', 125)))->not->toBe([]);
    });

    // Expected: a strong password typed differently the second time is refused.
    it('needs the password to be typed the same way twice', function () {
        expect(passwordPolicyErrors('N3w-Secure-Passw0rd!', 'N3w-Secure-Passw0rd?'))
            ->toContain('The password field confirmation does not match.');
    });
});
