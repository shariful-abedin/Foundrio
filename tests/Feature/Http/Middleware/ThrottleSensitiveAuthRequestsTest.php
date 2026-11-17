<?php

use App\Http\Middleware\ThrottleSensitiveAuthRequests;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

it('returns 429 after ten verification code attempts from one IP', function () {
    foreach (range(1, 10) as $attempt) {
        $this->post(route('password.verify.store'), ['code' => '000000']);
    }

    $response = $this->post(route('password.verify.store'), ['code' => '000000']);

    $response->assertTooManyRequests();
});

it('returns 429 after ten password confirmation attempts from one IP', function () {
    $user = User::factory()->employee()->create();

    foreach (range(1, 10) as $attempt) {
        $this->actingAs($user)->post(route('password.confirm.store'), ['password' => 'wrong-password']);
    }

    $response = $this->actingAs($user)->post(route('password.confirm.store'), ['password' => 'password']);

    $response->assertTooManyRequests();
});

it('returns 429 after ten password change attempts from one IP', function () {
    $user = User::factory()->employee()->create();
    $payload = [
        'current_password' => 'wrong-password',
        'password' => 'N3w-Secure-Passw0rd!',
        'password_confirmation' => 'N3w-Secure-Passw0rd!',
    ];

    foreach (range(1, 10) as $attempt) {
        $this->actingAs($user)->put(route('user-password.update'), $payload);
    }

    $response = $this->actingAs($user)->put(route('user-password.update'), [...$payload, 'current_password' => 'password']);

    $response->assertTooManyRequests();
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

/**
 * Send a request to the named route from the given IP straight through the
 * middleware, returning the HTTP status it produced.
 */
function sensitiveRequestStatus(string $routeName, string $method = 'POST', string $ip = '203.0.113.10'): int
{
    $request = Request::create('/sensitive', $method, server: ['REMOTE_ADDR' => $ip]);
    $request->setRouteResolver(fn (): Route => (new Route($method, '/sensitive', []))->name($routeName));

    try {
        return (new ThrottleSensitiveAuthRequests)->handle($request, fn (): Response => new Response('next'))->getStatusCode();
    } catch (HttpException $exception) {
        return $exception->getStatusCode();
    }
}

/*
 * Phase 2 (Group 1) tests: one describe block per application method.
 * Run only these: php artisan test tests/Feature/Http/Middleware/ThrottleSensitiveAuthRequestsTest.php --filter="ThrottleSensitiveAuthRequests::"
 */
describe('ThrottleSensitiveAuthRequests::handle', function () {
    // Expected: requests 1–5 get 200, request 6 gets 429 Too Many Requests.
    it('allows five reset-code requests a minute from one IP and refuses the sixth', function () {
        $statuses = array_map(fn (): int => sensitiveRequestStatus('password.email'), range(1, 6));

        expect(array_slice($statuses, 0, 5))->toBe([200, 200, 200, 200, 200])
            ->and($statuses[5])->toBe(429);
    });

    // Expected: the blocked IP gets 429 while a different IP still gets 200.
    it('counts each IP address separately', function () {
        foreach (range(1, 5) as $attempt) {
            sensitiveRequestStatus('password.email', ip: '203.0.113.10');
        }

        expect(sensitiveRequestStatus('password.email', ip: '203.0.113.10'))->toBe(429)
            ->and(sensitiveRequestStatus('password.email', ip: '198.51.100.7'))->toBe(200);
    });

    // Expected: 20 GET requests all get 200.
    it('never counts safe GET requests, such as opening the form', function () {
        $statuses = array_map(fn (): int => sensitiveRequestStatus('password.email', 'GET'), range(1, 20));

        expect(array_unique($statuses))->toBe([200]);
    });

    // Expected: 20 POST requests to another route all get 200.
    it('leaves routes outside its list alone', function () {
        $statuses = array_map(fn (): int => sensitiveRequestStatus('project-inquiry.store'), range(1, 20));

        expect(array_unique($statuses))->toBe([200]);
    });
});
