<?php

/*
 * Tests for App\Http\Requests\Admin\DestroyEmployeeRequest: who may delete an
 * employee account, and the "tick to confirm" box.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Admin/DestroyEmployeeRequestTest.php
 */

use App\Http\Requests\Admin\DestroyEmployeeRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

describe('DestroyEmployeeRequest::authorize', function () {
    // Expected: the super administrator is allowed to delete an employee.
    it('lets the super administrator delete an employee', function () {
        $result = $this->submitFormRequest(DestroyEmployeeRequest::class, ['confirm_deletion' => '1'], User::factory()->superAdmin()->create(), ['employee' => User::factory()->employee()->create()], 'DELETE');

        expect($result->authorized)->toBeTrue();
    });

    // Expected: even the employee's own manager is refused (403); only the super administrator deletes accounts.
    it('refuses the administrator who manages the employee', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();

        $result = $this->submitFormRequest(DestroyEmployeeRequest::class, ['confirm_deletion' => '1'], $administrator, ['employee' => $employee], 'DELETE');

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(403);
    });
});

describe('DestroyEmployeeRequest::rules', function () {
    // Expected: without the ticked box the request fails on "confirm_deletion".
    it('requires the confirmation box to be ticked', function () {
        $result = $this->submitFormRequest(DestroyEmployeeRequest::class, ['confirm_deletion' => '0'], User::factory()->superAdmin()->create(), ['employee' => User::factory()->employee()->create()], 'DELETE');

        expect($result->errors)->toHaveKey('confirm_deletion');
    });

    // Expected: with the box ticked the request passes.
    it('passes once the box is ticked', function () {
        $result = $this->submitFormRequest(DestroyEmployeeRequest::class, ['confirm_deletion' => 'on'], User::factory()->superAdmin()->create(), ['employee' => User::factory()->employee()->create()], 'DELETE');

        expect($result->passed())->toBeTrue();
    });
});

describe('DestroyEmployeeRequest::messages', function () {
    // Expected: the message "Tick the box to confirm that you want to delete this employee."
    it('explains what to do when the box is not ticked', function () {
        $result = $this->submitFormRequest(DestroyEmployeeRequest::class, [], User::factory()->superAdmin()->create(), ['employee' => User::factory()->employee()->create()], 'DELETE');

        expect($result->error('confirm_deletion'))->toBe('Tick the box to confirm that you want to delete this employee.');
    });

    // Expected: every custom message belongs to a field that has a rule.
    it('only has messages for fields that are validated', function () {
        $request = new DestroyEmployeeRequest;

        foreach (array_keys($request->messages()) as $key) {
            expect($request->rules())->toHaveKey(explode('.', $key)[0]);
        }
    });
});
