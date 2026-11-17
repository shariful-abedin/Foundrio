<?php

/*
 * Tests for App\Http\Requests\Admin\StoreAdministratorRequest: the form a super
 * administrator fills in to create an administrator account.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Admin/StoreAdministratorRequestTest.php
 */

use App\Http\Requests\Admin\StoreAdministratorRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

/**
 * A complete, valid "new administrator" form.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function newAdministratorForm(array $overrides = []): array
{
    return [
        'name' => 'Nusrat Jahan',
        'email' => 'nusrat@example.com',
        'password' => 'Temp0rary!Pass#',
        'password_confirmation' => 'Temp0rary!Pass#',
        ...$overrides,
    ];
}

describe('StoreAdministratorRequest::authorize', function () {
    // Expected: the super administrator may create administrator accounts.
    it('lets the super administrator create an administrator', function () {
        $result = $this->submitFormRequest(StoreAdministratorRequest::class, newAdministratorForm(), User::factory()->superAdmin()->create());

        expect($result->authorized)->toBeTrue();
    });

    // Expected: an administrator or employee is refused with 403.
    it('refuses administrators and employees', function (string $role) {
        $result = $this->submitFormRequest(StoreAdministratorRequest::class, newAdministratorForm(), User::factory()->{$role}()->create());

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(403);
    })->with(['admin', 'employee']);
});

describe('StoreAdministratorRequest::rules', function () {
    // Expected: a complete form with a strong, confirmed password passes.
    it('accepts a complete form', function () {
        $result = $this->submitFormRequest(StoreAdministratorRequest::class, newAdministratorForm(), User::factory()->superAdmin()->create());

        expect($result->passed())->toBeTrue();
    });

    // Expected: errors on name, email and password when they are missing, invalid or too weak.
    it('rejects a missing name, an invalid email and a weak password', function () {
        $result = $this->submitFormRequest(StoreAdministratorRequest::class, newAdministratorForm([
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]), User::factory()->superAdmin()->create());

        expect($result->errors)->toHaveKeys(['name', 'email', 'password']);
    });
});

describe('StoreAdministratorRequest::messages', function () {
    // Expected: the message "An account with this email address already exists."
    it('explains that the email address is already taken', function () {
        User::factory()->employee()->create(['email' => 'nusrat@example.com']);

        $result = $this->submitFormRequest(StoreAdministratorRequest::class, newAdministratorForm(), User::factory()->superAdmin()->create());

        expect($result->error('email'))->toBe('An account with this email address already exists.');
    });

    // Expected: every custom message belongs to a field that has a rule.
    it('only has messages for fields that are validated', function () {
        $result = $this->submitFormRequest(StoreAdministratorRequest::class, newAdministratorForm(), User::factory()->superAdmin()->create());

        foreach (array_keys($result->request->messages()) as $key) {
            expect($result->request->rules())->toHaveKey(explode('.', $key)[0]);
        }
    });
});

describe('StoreAdministratorRequest::prepareForValidation (protected)', function () {
    // Expected: "  Nusrat@Example.COM " is saved as "nusrat@example.com".
    it('trims the email address and stores it in lower case', function () {
        $result = $this->submitFormRequest(StoreAdministratorRequest::class, newAdministratorForm(['email' => '  Nusrat@Example.COM ']), User::factory()->superAdmin()->create());

        expect($result->request->validated('email'))->toBe('nusrat@example.com');
    });

    // Expected: "NUSRAT@example.com" is recognised as the existing "nusrat@example.com" and refused.
    it('spots an existing address even when it is typed in capitals', function () {
        User::factory()->admin()->create(['email' => 'nusrat@example.com']);

        $result = $this->submitFormRequest(StoreAdministratorRequest::class, newAdministratorForm(['email' => 'NUSRAT@example.com']), User::factory()->superAdmin()->create());

        expect($result->errors)->toHaveKey('email');
    });
});
