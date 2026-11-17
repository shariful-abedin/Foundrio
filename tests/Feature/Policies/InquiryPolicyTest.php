<?php

use App\Models\Inquiry;
use App\Models\User;
use App\Policies\InquiryPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lets only administrators see and manage inquiries', function (User $user, bool $allowed) {
    $inquiry = Inquiry::factory()->create();

    expect($user->can('viewAny', Inquiry::class))->toBe($allowed)
        ->and($user->can('view', $inquiry))->toBe($allowed)
        ->and($user->can('update', $inquiry))->toBe($allowed)
        ->and($user->can('delete', $inquiry))->toBe($allowed);
})->with([
    'administrator' => [fn () => User::factory()->admin()->create(), true],
    'employee' => [fn () => User::factory()->employee()->create(), false],
    'user' => [fn () => User::factory()->create(), false],
]);

/*
 * Phase 2 (Group 1) tests: one describe block per application method.
 * Run only these: php artisan test tests/Feature/Policies/InquiryPolicyTest.php --filter="InquiryPolicy::"
 */
describe('InquiryPolicy::viewAny', function () {
    // Expected: true for super admin and admin.
    it('lets both administrator roles open the inquiry list', function (string $role) {
        expect((new InquiryPolicy)->viewAny(User::factory()->{$role}()->make()))->toBeTrue();
    })->with(['superAdmin', 'admin']);

    // Expected: false for an employee.
    it('keeps employees out of the inquiry list', function () {
        expect((new InquiryPolicy)->viewAny(User::factory()->employee()->make()))->toBeFalse();
    });
});

describe('InquiryPolicy::view', function () {
    // Expected: true for super admin and admin.
    it('lets an administrator read any inquiry', function (string $role) {
        expect((new InquiryPolicy)->view(User::factory()->{$role}()->make(), Inquiry::factory()->create()))->toBeTrue();
    })->with(['superAdmin', 'admin']);

    // Expected: returns false.
    it('stops an employee reading an inquiry', function () {
        expect((new InquiryPolicy)->view(User::factory()->employee()->make(), Inquiry::factory()->create()))->toBeFalse();
    });
});

describe('InquiryPolicy::update', function () {
    // Expected: true for super admin and admin.
    it('lets an administrator change the status of an inquiry', function (string $role) {
        expect((new InquiryPolicy)->update(User::factory()->{$role}()->make(), Inquiry::factory()->create()))->toBeTrue();
    })->with(['superAdmin', 'admin']);

    // Expected: false for both.
    it('stops an employee, or an account with the retired User role, changing an inquiry', function () {
        $inquiry = Inquiry::factory()->create();

        expect((new InquiryPolicy)->update(User::factory()->employee()->make(), $inquiry))->toBeFalse()
            ->and((new InquiryPolicy)->update(User::factory()->make(), $inquiry))->toBeFalse();
    });
});

describe('InquiryPolicy::delete', function () {
    // Expected: true for super admin and admin.
    it('lets an administrator delete an inquiry', function (string $role) {
        expect((new InquiryPolicy)->delete(User::factory()->{$role}()->make(), Inquiry::factory()->create()))->toBeTrue();
    })->with(['superAdmin', 'admin']);

    // Expected: returns false.
    it('stops an employee deleting an inquiry', function () {
        expect((new InquiryPolicy)->delete(User::factory()->employee()->make(), Inquiry::factory()->create()))->toBeFalse();
    });
});
