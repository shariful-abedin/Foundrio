<?php

/*
 * Tests for App\Http\Requests\Admin\UpdateAdministratorRequest: the form for
 * editing an administrator's name and email address.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Admin/UpdateAdministratorRequestTest.php
 */

use App\Http\Requests\Admin\UpdateAdministratorRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

describe('UpdateAdministratorRequest::authorize', function () {
    // Expected: the super administrator may edit an administrator account.
    it('lets the super administrator edit an administrator', function () {
        $administrator = User::factory()->admin()->create();

        $result = $this->submitFormRequest(UpdateAdministratorRequest::class, ['name' => 'New Name', 'email' => $administrator->email], User::factory()->superAdmin()->create(), ['administrator' => $administrator], 'PUT');

        expect($result->authorized)->toBeTrue();
    });

    // Expected: an administrator cannot edit their own or another administrator's account (403).
    it('refuses administrators, even for their own account', function () {
        $administrator = User::factory()->admin()->create();

        $result = $this->submitFormRequest(UpdateAdministratorRequest::class, ['name' => 'New Name', 'email' => $administrator->email], $administrator, ['administrator' => $administrator], 'PUT');

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(403);
    });
});

describe('UpdateAdministratorRequest::rules', function () {
    // Expected: keeping the same email address passes, and no password is asked for.
    it('lets the administrator keep their own email address without a password', function () {
        $administrator = User::factory()->admin()->create(['email' => 'rajin@foundrio.test']);

        $result = $this->submitFormRequest(UpdateAdministratorRequest::class, ['name' => 'Rajin Ahmed', 'email' => 'rajin@foundrio.test'], User::factory()->superAdmin()->create(), ['administrator' => $administrator], 'PUT');

        expect($result->passed())->toBeTrue();
    });

    // Expected: taking an address that belongs to another account is refused with the "already exists" message.
    it('refuses an email address that belongs to another account', function () {
        $administrator = User::factory()->admin()->create();
        User::factory()->employee()->create(['email' => 'taken@foundrio.test']);

        $result = $this->submitFormRequest(UpdateAdministratorRequest::class, ['name' => 'Rajin Ahmed', 'email' => 'taken@foundrio.test'], User::factory()->superAdmin()->create(), ['administrator' => $administrator], 'PUT');

        expect($result->error('email'))->toBe('An account with this email address already exists.');
    });
});
