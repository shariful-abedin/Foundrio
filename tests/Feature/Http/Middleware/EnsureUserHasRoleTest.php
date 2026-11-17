<?php

/*
 * Tests for App\Http\Middleware\EnsureUserHasRole: allowing a route only for the listed
 * roles ("role:admin" etc.).
 *
 * Run: php artisan test tests/Feature/Http/Middleware/EnsureUserHasRoleTest.php
 */

use App\Http\Middleware\EnsureUserHasRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

/**
 * Run the role middleware for the given user and allowed roles, returning the
 * HTTP status: 200 when the request continued, otherwise the abort status.
 */
function roleGateStatus(?User $user, string ...$roles): int
{
    $request = Request::create('/admin', 'GET');
    $request->setUserResolver(fn (): ?User => $user);

    try {
        return (new EnsureUserHasRole)->handle($request, fn (): Response => new Response('next'), ...$roles)->getStatusCode();
    } catch (HttpException $exception) {
        return $exception->getStatusCode();
    }
}

describe('EnsureUserHasRole::handle', function () {
    // Expected: status 200 for super admin and admin on a "super_admin,admin" route.
    it('lets a user through when their role is one of those listed', function (string $role) {
        expect(roleGateStatus(User::factory()->{$role}()->make(), 'super_admin', 'admin'))->toBe(200);
    })->with(['superAdmin', 'admin']);

    // Expected: the request is refused with HTTP 403 Forbidden.
    it('refuses with 403 when the role is not listed', function () {
        expect(roleGateStatus(User::factory()->employee()->make(), 'super_admin', 'admin'))->toBe(403)
            ->and(roleGateStatus(User::factory()->admin()->make(), 'super_admin'))->toBe(403)
            ->and(roleGateStatus(User::factory()->make(), 'super_admin', 'admin', 'employee'))->toBe(403);
    });

    // Expected: the request is refused with HTTP 403 Forbidden.
    it('refuses a guest with 403', function () {
        expect(roleGateStatus(null, 'employee'))->toBe(403);
    });

    // Expected: "Admin" and "super_admin" are refused (403) for an admin; only "admin"
    // is allowed (200).
    it('matches the role value exactly, not by prefix or case', function () {
        $administrator = User::factory()->admin()->make();

        expect(roleGateStatus($administrator, 'Admin'))->toBe(403)
            ->and(roleGateStatus($administrator, 'super_admin'))->toBe(403)
            ->and(roleGateStatus($administrator, 'admin'))->toBe(200);
    });
});
