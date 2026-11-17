<?php

/*
 * Tests for App\Http\Middleware\EnsurePasswordIsChanged: forcing users to replace their
 * temporary password first.
 *
 * Run: php artisan test tests/Feature/Http/Middleware/EnsurePasswordIsChangedTest.php
 */

use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

/**
 * Build a request made by the given user (or a guest).
 *
 * @param  array<string, string>  $server
 */
function requestForPasswordCheck(?User $user, string $method = 'GET', array $server = []): Request
{
    $request = Request::create('/employee', $method, server: $server);
    $request->setUserResolver(fn (): ?User => $user);

    return $request;
}

describe('EnsurePasswordIsChanged::handle', function () {
    // Expected: the request continues.
    it('lets a user who has replaced the temporary password, or a guest, continue', function (?string $role) {
        $user = $role === null ? null : User::factory()->{$role}()->create();

        $response = (new EnsurePasswordIsChanged)->handle(requestForPasswordCheck($user), fn (): Response => new Response('next'));

        expect($response->getContent())->toBe('next');
    })->with(['employee' => 'employee', 'administrator' => 'admin', 'guest' => null]);

    // Expected: the controller never runs and the user is redirected to the
    // change-password page.
    it('stops a form submission from a user on a temporary password before it reaches the controller', function () {
        $user = User::factory()->admin()->withTemporaryPassword()->create();
        $controllerRan = false;

        $response = (new EnsurePasswordIsChanged)->handle(requestForPasswordCheck($user, 'POST'), function () use (&$controllerRan): Response {
            $controllerRan = true;

            return new Response('next');
        });

        expect($controllerRan)->toBeFalse()
            ->and($response->isRedirect(route('password.change')))->toBeTrue();
    });

    // Expected: 403 with "You must change your temporary password before continuing."
    it('answers an AJAX request with 403 rather than a redirect it cannot follow', function () {
        $user = User::factory()->employee()->withTemporaryPassword()->create();
        $request = requestForPasswordCheck($user, server: ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest', 'HTTP_ACCEPT' => '*/*']);

        try {
            (new EnsurePasswordIsChanged)->handle($request, fn (): Response => new Response('next'));
            $this->fail('An AJAX request on a temporary password was let through.');
        } catch (HttpException $exception) {
            expect($exception->getStatusCode())->toBe(403)
                ->and($exception->getMessage())->toBe('You must change your temporary password before continuing.');
        }
    });
});
