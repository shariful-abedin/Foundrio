<?php

/*
 * Tests for App\Http\Requests\Admin\DestroyProjectInquiryRequest: who may delete
 * a project inquiry, and the "tick to confirm" box.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Admin/DestroyProjectInquiryRequestTest.php
 */

use App\Http\Requests\Admin\DestroyProjectInquiryRequest;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

describe('DestroyProjectInquiryRequest::authorize', function () {
    // Expected: both administrator roles may delete an inquiry.
    it('lets both administrator roles delete an inquiry', function (string $role) {
        $result = $this->submitFormRequest(DestroyProjectInquiryRequest::class, ['confirm_deletion' => '1'], User::factory()->{$role}()->create(), ['projectInquiry' => Inquiry::factory()->create()], 'DELETE');

        expect($result->authorized)->toBeTrue();
    })->with(['superAdmin', 'admin']);

    // Expected: an employee is refused with 403.
    it('refuses an employee', function () {
        $result = $this->submitFormRequest(DestroyProjectInquiryRequest::class, ['confirm_deletion' => '1'], User::factory()->employee()->create(), ['projectInquiry' => Inquiry::factory()->create()], 'DELETE');

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(403);
    });
});

describe('DestroyProjectInquiryRequest::rules', function () {
    // Expected: an unticked box fails on "confirm_deletion".
    it('requires the confirmation box to be ticked', function () {
        $result = $this->submitFormRequest(DestroyProjectInquiryRequest::class, ['confirm_deletion' => 'no'], User::factory()->admin()->create(), ['projectInquiry' => Inquiry::factory()->create()], 'DELETE');

        expect($result->errors)->toHaveKey('confirm_deletion');
    });

    // Expected: a ticked box passes.
    it('passes once the box is ticked', function () {
        $result = $this->submitFormRequest(DestroyProjectInquiryRequest::class, ['confirm_deletion' => '1'], User::factory()->admin()->create(), ['projectInquiry' => Inquiry::factory()->create()], 'DELETE');

        expect($result->passed())->toBeTrue();
    });
});

describe('DestroyProjectInquiryRequest::messages', function () {
    // Expected: the message "Tick the box to confirm that you want to delete this inquiry."
    it('explains what to do when the box is not ticked', function () {
        $result = $this->submitFormRequest(DestroyProjectInquiryRequest::class, [], User::factory()->admin()->create(), ['projectInquiry' => Inquiry::factory()->create()], 'DELETE');

        expect($result->error('confirm_deletion'))->toBe('Tick the box to confirm that you want to delete this inquiry.');
    });

    // Expected: every custom message belongs to a field that has a rule.
    it('only has messages for fields that are validated', function () {
        $request = new DestroyProjectInquiryRequest;

        foreach (array_keys($request->messages()) as $key) {
            expect($request->rules())->toHaveKey(explode('.', $key)[0]);
        }
    });
});
