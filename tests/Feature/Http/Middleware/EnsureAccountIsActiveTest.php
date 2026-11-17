<?php

/*
 * Tests for App\Http\Middleware\EnsureAccountIsActive: blocking deactivated accounts
 * and accounts without a staff role.
 *
 * Run: php artisan test tests/Feature/Http/Middleware/EnsureAccountIsActiveTest.php
 */

use App\Http\Middleware\EnsureAccountIsActive;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

/**
 * Run the middleware for the given signed-in user, recording whether the
 * request was allowed to continue.
 *
 * @return array{response: Response, continued: bool}
 */
function runAccountIsActive(?User $user, bool $json = false): array
{
    if ($user !== null) {
        test()->actingAs($user);
    }

    $request = Request::create('/admin', 'GET', server: $json ? ['HTTP_ACCEPT' => 'application/json'] : []);
    $request->setLaravelSession(app('session.store'));
    $request->setUserResolver(fn (): ?User => $user);
    $continued = false;

    $response = (new EnsureAccountIsActive)->handle($request, function () use (&$continued): Response {
        $continued = true;

        return new Response('next');
    });

    return ['response' => $response, 'continued' => $continued];
}

describe('EnsureAccountIsActive::handle', function () {
    // Expected: the request continues for super admin, admin, employee and guest.
    it('lets an active staff member, or a guest, continue', function (?string $role) {
        $result = runAccountIsActive($role === null ? null : User::factory()->{$role}()->create());

        expect($result['continued'])->toBeTrue()
            ->and($result['response']->getContent())->toBe('next');
    })->with(['super administrator' => 'superAdmin', 'administrator' => 'admin', 'employee' => 'employee', 'guest' => null]);

    // Expected: redirect to the sign-in page; the session data is gone and the CSRF
    // token is new.
    it('throws away the session data and CSRF token of a deactivated account', function () {
        $session = app('session.store');
        $session->put('marker', 'confidential');
        $previousToken = $session->token();

        $result = runAccountIsActive(User::factory()->employee()->inactive()->create());

        expect($result['continued'])->toBeFalse()
            ->and($result['response']->isRedirect(route('admin.login')))->toBeTrue()
            ->and($session->has('marker'))->toBeFalse()
            ->and($session->token())->not->toBe($previousToken);
    });

    // Expected: the message "Your account is not active. Please contact an
    // administrator."
    it('reports a deactivated account as not active even when it also lacks a staff role', function () {
        $result = runAccountIsActive(User::factory()->inactive()->create());

        expect($result['continued'])->toBeFalse()
            ->and(session('errors')->first('email'))->toBe('Your account is not active. Please contact an administrator.');
    });

    // Expected: 403 with "This account cannot sign in. Please contact an
    // administrator.", and the user is signed out.
    it('answers a JSON client without a staff role with 403 and the role reason, and signs it out', function () {
        try {
            runAccountIsActive(User::factory()->create(), json: true);
            $this->fail('A JSON client without a staff role was let through.');
        } catch (HttpException $exception) {
            expect($exception->getStatusCode())->toBe(403)
                ->and($exception->getMessage())->toBe('This account cannot sign in. Please contact an administrator.');
        }

        expect(Auth::guard('web')->check())->toBeFalse();
    });
});
