<?php

/*
 * Tests for App\Http\Middleware\SecurityHeaders: the security headers added to every
 * response.
 *
 * Run: php artisan test tests/Feature/Http/Middleware/SecurityHeadersTest.php
 */

use App\Http\Middleware\SecurityHeaders;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

uses(RefreshDatabase::class);

/**
 * Pass a request through the middleware with the given downstream response.
 */
function withSecurityHeaders(Request $request, ?Response $downstream = null): Response
{
    return (new SecurityHeaders)->handle($request, fn (): Response => $downstream ?? new Response('ok'));
}

describe('SecurityHeaders::handle', function () {
    // Expected: HTTPS responses get Strict-Transport-Security and
    // "upgrade-insecure-requests"; HTTP responses get neither.
    it('adds HSTS and upgrade-insecure-requests only to HTTPS requests', function () {
        $secure = withSecurityHeaders(Request::create('https://foundrio.test/'));
        $plain = withSecurityHeaders(Request::create('http://foundrio.test/'));

        expect($secure->headers->get('Strict-Transport-Security'))->toBe('max-age=31536000; includeSubDomains')
            ->and($secure->headers->get('Content-Security-Policy'))->toEndWith('; upgrade-insecure-requests')
            ->and($plain->headers->has('Strict-Transport-Security'))->toBeFalse()
            ->and($plain->headers->get('Content-Security-Policy'))->not->toContain('upgrade-insecure-requests');
    });

    // Expected: no X-Powered-By header; Cross-Origin-Opener-Policy is "same-origin";
    // camera and location are disabled.
    it('removes X-Powered-By and sends the isolation headers on every response', function () {
        $downstream = new Response('ok');
        $downstream->headers->set('X-Powered-By', 'PHP/8.4');

        $headers = withSecurityHeaders(Request::create('/'), $downstream)->headers;

        expect($headers->has('X-Powered-By'))->toBeFalse()
            ->and($headers->get('Cross-Origin-Opener-Policy'))->toBe('same-origin')
            ->and($headers->get('Permissions-Policy'))->toContain('camera=()')->toContain('geolocation=()');
    });

    // Expected: "Cache-Control: no-store, private" for signed-in pages only, not for
    // downloads or guest pages.
    it('keeps pages for a signed-in user out of shared caches, but not downloads or guest pages', function () {
        $signedIn = Request::create('/admin');
        $signedIn->setUserResolver(fn (): User => User::factory()->admin()->make());

        $download = new Response('file');
        $download->headers->set('Content-Disposition', 'attachment; filename="proof.pdf"');

        expect(withSecurityHeaders($signedIn)->headers->get('Cache-Control'))->toBe('no-store, private')
            ->and(withSecurityHeaders($signedIn, $download)->headers->get('Cache-Control'))->not->toContain('no-store')
            ->and(withSecurityHeaders(Request::create('/'))->headers->get('Cache-Control'))->not->toContain('no-store');
    });

    // Expected: no Content-Security-Policy only on a 500 page in debug mode; every
    // other case has one.
    it('skips the content security policy only for server errors while debug mode is on', function () {
        config(['app.debug' => true]);
        $debugError = withSecurityHeaders(Request::create('/'), new Response('error', 500));
        $debugNotFound = withSecurityHeaders(Request::create('/'), new Response('missing', 404));

        config(['app.debug' => false]);
        $productionError = withSecurityHeaders(Request::create('/'), new Response('error', 500));

        expect($debugError->headers->has('Content-Security-Policy'))->toBeFalse()
            ->and($debugError->headers->get('X-Frame-Options'))->toBe('DENY')
            ->and($debugNotFound->headers->has('Content-Security-Policy'))->toBeTrue()
            ->and($productionError->headers->has('Content-Security-Policy'))->toBeTrue();
    });
});
