<?php

/*
 * Tests for App\Providers\FortifyServiceProvider::lockedOutResponse: what a
 * client sees when one IP address tries to sign in more than 30 times a
 * minute (the per-IP limit that sits in front of the Proxy's per-email limit).
 *
 * Run: php artisan test tests/Feature/Providers/FortifyServiceProviderTest.php
 */

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

uses(RefreshDatabase::class);

/**
 * The response the "login" rate limiter gives once it trips, for a request
 * with the given headers, when the client must wait 90 seconds.
 *
 * @param  array<string, string>  $server
 */
function lockedOutLoginResponse(array $server = []): Response
{
    $request = Request::create('/admin/login', 'POST', ['email' => 'jane@example.com', 'password' => 'secret'], server: $server);
    $request->setLaravelSession(app('session.store'));
    $limit = RateLimiter::limiter('login')($request);

    return ($limit->responseCallback)($request, ['Retry-After' => 90]);
}

describe('FortifyServiceProvider::lockedOutResponse (private, via the "login" rate limiter)', function () {
    // Expected: a browser is sent back to /admin/login with "Too many login attempts. Please try again in 90 seconds.",
    // the email is kept in the form, the password is not, and the lockout is announced for the audit log.
    it('sends a browser back to the sign-in form with the reason and audits it', function () {
        Event::fake([Lockout::class]);

        $response = lockedOutLoginResponse();

        expect($response->isRedirect(route('admin.login')))->toBeTrue()
            ->and(session('errors')->first('email'))->toBe('Too many login attempts. Please try again in 90 seconds.')
            ->and(session()->getOldInput('email'))->toBe('jane@example.com')
            ->and(session()->getOldInput('password'))->toBeNull();
        Event::assertDispatched(Lockout::class);
    });

    // Expected: a JSON client gets 429 with the message on "email" and a Retry-After header of 90.
    it('answers a JSON client with 429 and how long to wait', function () {
        $response = lockedOutLoginResponse(['HTTP_ACCEPT' => 'application/json']);

        expect($response->getStatusCode())->toBe(429)
            ->and(json_decode($response->getContent(), true)['errors']['email'][0])->toBe('Too many login attempts. Please try again in 90 seconds.')
            ->and($response->headers->get('Retry-After'))->toBe('90');
    });
});
