<?php

/*
 * Tests for App\Http\Responses\LoginResponse: where a user is sent after signing in.
 *
 * Run: php artisan test tests/Feature/Http/Responses/LoginResponseTest.php
 */

use App\Http\Responses\LoginResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

uses(RefreshDatabase::class);

/**
 * A request from the given user carrying a session.
 *
 * @param  array<string, mixed>  $session
 */
function requestAfterSignIn(User $user, array $session = [], bool $json = false): Request
{
    $request = Request::create('/admin/login', 'POST', server: $json ? ['HTTP_ACCEPT' => 'application/json'] : []);
    $request->setLaravelSession($store = app('session.store'));
    $store->put($session);
    $request->setUserResolver(fn (): User => $user);

    return $request;
}

describe('LoginResponse::toResponse', function () {
    // Expected: a JSON client receives {"two_factor": false} instead of a redirect.
    it('tells a JSON client that no two-factor step is needed instead of redirecting', function () {
        $response = (new LoginResponse)->toResponse(requestAfterSignIn(User::factory()->admin()->make(), json: true));

        expect($response)->toBeInstanceOf(JsonResponse::class)
            ->and($response->getData(true))->toBe(['two_factor' => false]);
    });

    // Expected: an employee who asked for a /workspace page is sent back to that page.
    it('returns an employee to a page they requested in the shared workspace', function () {
        $intended = url('workspace/notifications');

        $response = (new LoginResponse)->toResponse(requestAfterSignIn(User::factory()->employee()->make(), ['url.intended' => $intended]));

        expect($response->getTargetUrl())->toBe($intended);
    });

    // Expected: the remembered page is removed from the session after it is used.
    it('uses the requested page only once, then forgets it', function () {
        $request = requestAfterSignIn(User::factory()->admin()->make(), ['url.intended' => url('admin/tasks')]);

        (new LoginResponse)->toResponse($request);

        expect($request->session()->has('url.intended'))->toBeFalse();
    });

    // Expected: super admin and admin go to the admin dashboard, an employee to the employee dashboard.
    it('sends each role to its own dashboard when nothing was requested', function (string $role, string $home) {
        $response = (new LoginResponse)->toResponse(requestAfterSignIn(User::factory()->{$role}()->make()));

        expect($response->getTargetUrl())->toBe(route($home));
    })->with([
        ['superAdmin', 'admin.dashboard'],
        ['admin', 'admin.dashboard'],
        ['employee', 'employee.dashboard'],
    ]);
});
