<?php

/*
 * Tests for App\Http\Responses\LogoutResponse: what a user sees after signing out.
 *
 * Run: php artisan test tests/Feature/Http/Responses/LogoutResponseTest.php
 */

use App\Http\Responses\LogoutResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;

uses(RefreshDatabase::class);

/**
 * A sign-out request sent to the named route.
 */
function signOutRequest(string $routeName, bool $json = false): Request
{
    $request = Request::create('/logout', 'POST', server: $json ? ['HTTP_ACCEPT' => 'application/json'] : []);
    $request->setRouteResolver(fn (): Route => (new Route('POST', '/logout', []))->name($routeName));

    return $request;
}

describe('LogoutResponse::toResponse', function () {
    // Expected: a JSON client gets HTTP 204 No Content with an empty body, from either sign-out route.
    it('answers a JSON client with an empty 204, whichever sign-out route it used', function (string $routeName) {
        $response = (new LogoutResponse)->toResponse(signOutRequest($routeName, json: true));

        expect($response->getStatusCode())->toBe(204)
            ->and($response->getContent())->toBe('""');
    })->with(['admin.logout', 'logout']);

    // Expected: a browser is redirected to the configured logout page, without the admin "signed out" message.
    it('sends a browser that signed out elsewhere to the configured logout destination', function () {
        config(['fortify.redirects.logout' => '/goodbye']);

        $response = (new LogoutResponse)->toResponse(signOutRequest('logout'));

        expect($response->getTargetUrl())->toBe(url('/goodbye'))
            ->and(session()->has('status'))->toBeFalse();
    });
});
