<?php

/*
 * Tests for App\Http\Middleware\EndCurrentSession: signing out whoever is signed in
 * before someone new signs in.
 *
 * Run: php artisan test tests/Feature/Http/Middleware/EndCurrentSessionTest.php
 */

use App\Http\Middleware\EndCurrentSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

uses(RefreshDatabase::class);

describe('EndCurrentSession::handle', function () {
    // Expected: nobody is signed in when the request continues, the old session data is
    // gone and the CSRF token is new.
    it('signs out whoever is signed in and starts a fresh session before the request continues', function () {
        $this->actingAs(User::factory()->admin()->create());
        $session = app('session.store');
        $session->put('marker', 'previous user data');
        $previousToken = $session->token();

        $request = Request::create('/admin/login', 'POST');
        $request->setLaravelSession($session);
        $signedInWhenNextRan = null;

        $response = (new EndCurrentSession)->handle($request, function () use (&$signedInWhenNextRan): Response {
            $signedInWhenNextRan = Auth::check();

            return new Response('next');
        });

        expect($response->getContent())->toBe('next')
            ->and($signedInWhenNextRan)->toBeFalse()
            ->and($session->has('marker'))->toBeFalse()
            ->and($session->token())->not->toBe($previousToken);
    });

    // Expected: the request continues and the session data and CSRF token are
    // unchanged.
    it('lets a guest request straight through and leaves the session untouched', function () {
        $session = app('session.store');
        $session->put('marker', 'guest data');
        $token = $session->token();

        $request = Request::create('/admin/login', 'POST');
        $request->setLaravelSession($session);

        $response = (new EndCurrentSession)->handle($request, fn (): Response => new Response('next'));

        expect($response->getContent())->toBe('next')
            ->and($session->get('marker'))->toBe('guest data')
            ->and($session->token())->toBe($token);
    });
});
