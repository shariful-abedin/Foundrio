<?php

/*
 * Tests for the branded error pages in resources/views/errors: every status
 * gets its own page with the matching HTTP status, the pages need no
 * database, never reveal exception details, keep to the site's
 * Content-Security-Policy, and the 503 page works with maintenance mode.
 *
 * Run: php artisan test tests/Feature/View/ErrorPagesTest.php
 */

use Illuminate\Foundation\Exceptions\RegisterErrorViewPaths;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    // Production behaviour: with debug on, 5xx responses show the debug page.
    config(['app.debug' => false]);
});

/**
 * Register a throwaway route that fails with the given status and return its address.
 */
function routeFailingWith(int $status): string
{
    $uri = "/__error-page-test/{$status}";

    Route::get($uri, fn () => abort($status));

    return $uri;
}

/**
 * Count the database queries run while the callback executes.
 */
function queriesDuring(Closure $callback): int
{
    $queries = 0;

    DB::listen(function () use (&$queries): void {
        $queries++;
    });

    $callback();

    return $queries;
}

/**
 * Assert the response is a branded error page that keeps to the site's CSP:
 * no inline style attributes and no inline scripts.
 */
function assertBrandedErrorPage(TestResponse $response): void
{
    $html = (string) $response->getContent();

    expect($html)->toContain('css/errors.css')
        ->and($html)->toContain('js/errors.js')
        ->and($html)->toContain('class="error-page ')
        ->and($html)->not->toContain(' style="')
        ->and(preg_match('/<script\b(?![^>]*\bsrc=)/i', $html))->toBe(0);
}

dataset('error pages', [
    '400' => [400, 'Bad Request', 'Add Up.'],
    '401' => [401, 'Unauthorized', 'Site Pass'],
    '403' => [403, 'Access Forbidden', 'Restricted'],
    '404' => [404, 'Page Not Found', 'Oops! This Page Is'],
    '405' => [405, 'Method Not Allowed', 'Wrong Entrance'],
    '408' => [408, 'Request Timeout', 'The Clock Ran Out'],
    '419' => [419, 'Page Expired', 'Your Site Permit Has'],
    '429' => [429, 'Too Many Requests', 'Too Much Traffic'],
    '500' => [500, 'Internal Server Error', 'Something Went'],
    '502' => [502, 'Bad Gateway', 'The Bridge Is'],
    '503' => [503, 'Under Maintenance', 'Building Something'],
    '504' => [504, 'Gateway Timeout', 'The Delivery Is'],
]);

describe('error pages', function () {
    // Expected: each status renders its own page (not the 404 page) and keeps its status code.
    it('renders a dedicated page with the matching status', function (int $status, string $label, string $heading) {
        $response = $this->get(routeFailingWith($status));

        $response->assertStatus($status)
            ->assertSee($label)
            ->assertSee($heading)
            ->assertSee("E-{$status}");

        assertBrandedErrorPage($response);

        if ($status !== 404) {
            $response->assertDontSee('Under Construction');
        }
    })->with('error pages');

    // Expected: Home and Go Back both point at the public homepage (Go Back's safe fallback).
    it('links home and back to the public homepage', function () {
        $this->get(routeFailingWith(403))
            ->assertSee('href="'.url('/').'" class="error-page-button error-page-button--primary"', false)
            ->assertSee('data-error-page-back', false);
    });

    // Expected: an unknown address shows the 404 page with a 404 status.
    it('shows the 404 page for an address that does not exist', function () {
        $response = $this->get('/this-page-does-not-exist-'.Str::lower(Str::random(8)));

        $response->assertNotFound()->assertSee('Under Construction');
        assertBrandedErrorPage($response);
    });

    // Expected: posting to a GET-only page shows the 405 page.
    it('shows the 405 page for a method the route does not accept', function () {
        Route::get('/__error-page-test/get-only', fn () => 'ok');

        $this->post('/__error-page-test/get-only')->assertStatus(405)->assertSee('Wrong Entrance');
    });

    // Expected: a CSRF token mismatch shows the 419 page, whose Go Back reloads the previous page.
    it('shows the 419 page for an expired CSRF token', function () {
        Route::get('/__error-page-test/csrf', fn () => throw new TokenMismatchException);

        $this->get('/__error-page-test/csrf')
            ->assertStatus(419)
            ->assertSee('Page Expired')
            ->assertSee('data-error-page-back-mode="reload"', false);
    });

    // Expected: rate limiting shows the 429 page, keeps Retry-After and shows the wait.
    it('shows the 429 page with the retry window when rate limited', function () {
        Route::get('/__error-page-test/throttled', fn () => throw new ThrottleRequestsException('Too Many Attempts.', null, ['Retry-After' => 120]));

        $this->get('/__error-page-test/throttled')
            ->assertStatus(429)
            ->assertHeader('Retry-After', '120')
            ->assertSee('Too Much Traffic')
            ->assertSee('2 min');
    });

    // Expected: an unhandled exception shows the 500 page and none of its details.
    it('shows the 500 page without exception details', function () {
        Exceptions::fake();

        $secret = 'SQLSTATE[42S02] table secret_ledger missing in '.base_path('app/Secret.php');
        Route::get('/__error-page-test/crash', fn () => throw new RuntimeException($secret));

        $response = $this->get('/__error-page-test/crash');

        $response->assertStatus(500)
            ->assertSee('Something Went')
            ->assertDontSee('SQLSTATE')
            ->assertDontSee('secret_ledger')
            ->assertDontSee(base_path())
            ->assertDontSee('RuntimeException');

        assertBrandedErrorPage($response);
        Exceptions::assertReported(RuntimeException::class);
    });

    // Expected: a custom abort() message is never shown to the visitor.
    it('does not show the message passed to abort', function () {
        Route::get('/__error-page-test/forbidden', fn () => abort(403, 'Internal policy rule 7 failed'));

        $this->get('/__error-page-test/forbidden')
            ->assertForbidden()
            ->assertDontSee('Internal policy rule 7 failed');
    });

    // Expected: statuses without their own page use the branded 4xx/5xx fallbacks, keeping their status.
    it('uses the branded fallbacks for other statuses', function (int $status, string $label, string $heading) {
        $response = $this->get(routeFailingWith($status));

        $response->assertStatus($status)->assertSee($label)->assertSee($heading);
        assertBrandedErrorPage($response);
    })->with([
        '402' => [402, 'Payment Required', 'Measure Up.'],
        '410' => [410, 'Gone', 'Measure Up.'],
        '422' => [422, 'Unprocessable Content', 'Measure Up.'],
        '501' => [501, 'Not Implemented', 'Under Way.'],
    ]);

    // Expected: rendering error pages runs no database queries.
    it('renders without touching the database', function () {
        Exceptions::fake();
        Route::get('/__error-page-test/crash', fn () => throw new RuntimeException('boom'));

        $queries = queriesDuring(function () {
            $this->get('/missing-page')->assertNotFound();
            $this->get('/__error-page-test/crash')->assertStatus(500);
            $this->get(routeFailingWith(503))->assertStatus(503);
        });

        expect($queries)->toBe(0);
    });

    // Expected: JSON clients still get JSON errors, not the HTML pages.
    it('leaves JSON error responses unchanged', function () {
        $this->getJson('/api/does-not-exist')->assertNotFound()->assertExactJson(['message' => 'Not found.']);
        $this->getJson(routeFailingWith(403))->assertForbidden()->assertJsonStructure(['message']);
    });
});

describe('maintenance mode', function () {
    // Expected: while the site is down, pages answer 503 with the maintenance page and Retry-After.
    it('shows the 503 page while the application is down', function () {
        // An in-memory maintenance store, so the test never takes the real site down.
        config(['app.maintenance.driver' => 'cache', 'app.maintenance.store' => 'array']);

        $maintenance = app()->maintenanceMode();
        $maintenance->activate(['retry' => 60, 'status' => 503]);

        try {
            $response = $this->get('/');

            $response->assertStatus(503)
                ->assertHeader('Retry-After', '60')
                ->assertSee('Building Something')
                ->assertSee('under maintenance')
                ->assertSee('1 min');

            assertBrandedErrorPage($response);
        } finally {
            $maintenance->deactivate();
        }

        expect($maintenance->active())->toBeFalse()
            ->and(is_file(storage_path('framework/down')))->toBeFalse();
    });

    // Expected: `php artisan down --render="errors::503"` can pre-render the page with only $retryAfter.
    it('pre-renders the 503 page without an exception', function () {
        (new RegisterErrorViewPaths)();

        $html = view('errors::503', ['retryAfter' => 120])->render();

        expect($html)->toContain('Building Something')
            ->and($html)->toContain('2 min')
            ->and($html)->toContain('css/errors.css');
    });
});
