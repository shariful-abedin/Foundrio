<?php

/*
 * Tests for App\Http\Requests\Admin\UpdateProjectInquiryStatusRequest: moving a
 * project inquiry to another status (new, reviewed, in progress, completed).
 *
 * Run: php artisan test tests/Feature/Http/Requests/Admin/UpdateProjectInquiryStatusRequestTest.php
 */

use App\Http\Requests\Admin\UpdateProjectInquiryStatusRequest;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

describe('UpdateProjectInquiryStatusRequest::authorize', function () {
    // Expected: both administrator roles may change an inquiry's status.
    it('lets administrators change the status', function (string $role) {
        $result = $this->submitFormRequest(UpdateProjectInquiryStatusRequest::class, ['status' => 'reviewed'], User::factory()->{$role}()->create(), ['projectInquiry' => Inquiry::factory()->create()], 'PATCH');

        expect($result->authorized)->toBeTrue();
    })->with(['superAdmin', 'admin']);

    // Expected: an employee is refused with 403.
    it('refuses employees', function () {
        $result = $this->submitFormRequest(UpdateProjectInquiryStatusRequest::class, ['status' => 'reviewed'], User::factory()->employee()->create(), ['projectInquiry' => Inquiry::factory()->create()], 'PATCH');

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(403);
    });
});

describe('UpdateProjectInquiryStatusRequest::rules', function () {
    // Expected: each of the four inquiry statuses passes.
    it('accepts every inquiry status', function (string $status) {
        $result = $this->submitFormRequest(UpdateProjectInquiryStatusRequest::class, ['status' => $status], User::factory()->admin()->create(), ['projectInquiry' => Inquiry::factory()->create()], 'PATCH');

        expect($result->passed())->toBeTrue();
    })->with(['new', 'reviewed', 'in_progress', 'completed']);

    // Expected: a status that does not exist ("archived") fails on "status".
    it('refuses a status that does not exist', function () {
        $result = $this->submitFormRequest(UpdateProjectInquiryStatusRequest::class, ['status' => 'archived'], User::factory()->admin()->create(), ['projectInquiry' => Inquiry::factory()->create()], 'PATCH');

        expect($result->errors)->toHaveKey('status');
    });
});

describe('UpdateProjectInquiryStatusRequest::messages', function () {
    // Expected: "Choose a status." when nothing is chosen.
    it('asks for a status when none is chosen', function () {
        $result = $this->submitFormRequest(UpdateProjectInquiryStatusRequest::class, [], User::factory()->admin()->create(), ['projectInquiry' => Inquiry::factory()->create()], 'PATCH');

        expect($result->error('status'))->toBe('Choose a status.');
    });

    // Expected: "Choose one of the listed statuses." for an unknown status.
    it('asks for one of the listed statuses when an unknown one is sent', function () {
        $result = $this->submitFormRequest(UpdateProjectInquiryStatusRequest::class, ['status' => 'archived'], User::factory()->admin()->create(), ['projectInquiry' => Inquiry::factory()->create()], 'PATCH');

        expect($result->error('status'))->toBe('Choose one of the listed statuses.');
    });
});
