<?php

use App\Enums\AuditEvent;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\Auth\AuthenticationProxy;
use App\Services\Auth\AuthenticationService;
use App\Services\Auth\RealAuthenticationService;
use Illuminate\Cache\RateLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

it('resolves the authentication service to the proxy', function () {
    expect(app(AuthenticationService::class))->toBeInstanceOf(AuthenticationProxy::class)
        ->and(AuthenticationProxy::MAX_FAILED_ATTEMPTS)->toBe(5);
});

it('signs in with the correct password', function () {
    $user = User::factory()->employee()->create();

    $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route('employee.dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('still checks the password on the fifth attempt after four failed attempts', function () {
    $user = User::factory()->employee()->create();
    failSignIn($user->email, 4);

    $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route('employee.dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('blocks the sixth attempt after five wrong passwords, even with the right password, and audits it', function () {
    $this->freezeTime();
    $user = User::factory()->employee()->create();
    failSignIn($user->email, 5);

    $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route('admin.login'));
    $response->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);
    $this->assertGuest();
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::Lockout->value]);
});

it('stops blocked attempts before they reach the real authentication service', function () {
    $realService = $this->spy(RealAuthenticationService::class);

    foreach (range(1, 6) as $attempt) {
        $this->post(route('admin.login.store'), ['email' => 'jane@example.com', 'password' => 'password']);
    }

    $realService->shouldHaveReceived('authenticate')->times(5);
});

it('locks out an email address the same way whether or not it belongs to an account', function (string $email) {
    $this->freezeTime();
    User::factory()->employee()->create(['email' => 'jane@example.com']);
    failSignIn($email, 5);

    $response = $this->post(route('admin.login.store'), ['email' => $email, 'password' => 'password']);

    $response->assertRedirect(route('admin.login'));
    $response->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);
})->with([
    'registered email' => 'jane@example.com',
    'unknown email' => 'nobody@example.com',
]);

it('returns 429 with the lockout message to a JSON client', function () {
    $this->freezeTime();
    $user = User::factory()->employee()->create();

    foreach (range(1, 5) as $attempt) {
        $this->postJson(route('admin.login.store'), ['email' => $user->email, 'password' => 'wrong-password']);
    }

    $response = $this->postJson(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertTooManyRequests();
    $response->assertJsonValidationErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);
    $this->assertGuest();
});

it('keeps the lock when the browser starts a new session', function () {
    $this->freezeTime();
    $user = User::factory()->employee()->create();
    failSignIn($user->email, 5);
    $this->flushSession();

    $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $this->assertGuest();
});

it('keeps counting failed attempts for an email address when they come from different IP addresses', function () {
    $this->freezeTime();
    $user = User::factory()->employee()->create();

    foreach (range(1, 5) as $attempt) {
        $this->withServerVariables(['REMOTE_ADDR' => "203.0.113.{$attempt}"])
            ->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'wrong-password']);
    }

    $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
        ->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);
    $this->assertGuest();
});

it('starts counting from zero again after a successful login', function () {
    $user = User::factory()->employee()->create();
    failSignIn($user->email, 4);
    $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('employee.dashboard'));
    $this->post(route('logout'));
    failSignIn($user->email, 4);

    $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route('employee.dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('keeps a separate count for each user', function () {
    $this->freezeTime();
    $lockedOut = User::factory()->employee()->create();
    $otherUser = User::factory()->employee()->create();
    failSignIn($lockedOut->email, 5);

    $response = $this->post(route('admin.login.store'), ['email' => $otherUser->email, 'password' => 'password']);

    $response->assertRedirect(route('employee.dashboard'));
    $this->assertAuthenticatedAs($otherUser);
});

it('does not clear the count of an email address when a different user logs in', function () {
    $this->freezeTime();
    $user = User::factory()->employee()->create();
    $otherUser = User::factory()->employee()->create();
    failSignIn($user->email, 5);
    $this->post(route('admin.login.store'), ['email' => $otherUser->email, 'password' => 'password'])->assertRedirect(route('employee.dashboard'));
    $this->post(route('logout'));

    $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);
    $this->assertGuest();
});

it('keeps refusing logins until fifteen minutes after the first failed attempt', function () {
    $this->freezeTime();
    $user = User::factory()->employee()->create();
    failSignIn($user->email, 5);
    $this->travel(14)->minutes();

    $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 1 minute.']);
    $this->assertGuest();
});

it('allows logging in again fifteen minutes after the first failed attempt', function () {
    $this->freezeTime();
    $user = User::factory()->employee()->create();
    failSignIn($user->email, 5);
    $this->travel(15)->minutes();

    $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route('employee.dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('ends the lockout of an email address however it was capitalised when its failed attempts are cleared', function () {
    $this->freezeTime();
    $user = User::factory()->employee()->create(['email' => 'jane@example.com']);
    failSignIn('Jane@Example.COM', 5);

    app(AuthenticationProxy::class)->clearFailedAttempts('jane@example.com');
    $response = $this->post(route('admin.login.store'), ['email' => 'jane@example.com', 'password' => 'password']);

    $response->assertRedirect(route('employee.dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('keeps the lockout of every other email address when one is cleared', function () {
    $this->freezeTime();
    $user = User::factory()->employee()->create();
    $otherUser = User::factory()->employee()->create();
    failSignIn($user->email, 5);
    failSignIn($otherUser->email, 5);

    app(AuthenticationProxy::class)->clearFailedAttempts($user->email);
    $response = $this->post(route('admin.login.store'), ['email' => $otherUser->email, 'password' => 'password']);

    $response->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);
    $this->assertGuest();
});

it('removes the failed attempts from the database cache store the application uses', function () {
    $this->freezeTime();
    $proxy = new AuthenticationProxy(app(RealAuthenticationService::class), new RateLimiter(Cache::store('database')));
    $request = Request::create('/login', 'POST', ['email' => 'jane@example.com', 'password' => 'wrong-password']);
    $storedCounters = fn (): int => DB::table('cache')->where('key', 'like', '%login-attempts:%')->count();

    foreach (range(1, 5) as $attempt) {
        $proxy->authenticate($request);
    }
    expect($storedCounters())->toBe(2);

    $proxy->clearFailedAttempts('jane@example.com');

    expect($storedCounters())->toBe(0);
});

it('guards Fortify\'s /login endpoint too and sends the locked-out user to the staff sign-in page', function () {
    $this->freezeTime();
    $employee = User::factory()->employee()->create();
    failSignIn($employee->email, 5, 'login.store');

    $response = $this->post(route('login.store'), ['email' => $employee->email, 'password' => 'password']);

    $response->assertRedirect(route('admin.login'));
    $response->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);
    $this->assertGuest();
});

/*
 * Phase 2 (Group 1) tests: one describe block per application method.
 * Run only these: php artisan test tests/Feature/Services/Auth/AuthenticationProxyTest.php --filter="AuthenticationProxy::"
 */
describe('AuthenticationProxy::authenticate', function () {
    // Expected: the real service is called once and the proxy returns the same user.
    it('hands an allowed attempt to the real service and returns its answer unchanged', function () {
        $user = User::factory()->employee()->create();
        $request = Request::create('/admin/login', 'POST', ['email' => $user->email, 'password' => 'password']);
        $realService = Mockery::mock(RealAuthenticationService::class);
        $realService->shouldReceive('authenticate')->once()->with($request)->andReturn($user);

        $proxy = new AuthenticationProxy($realService, new RateLimiter(Cache::store('array')));

        expect($proxy->authenticate($request))->toBe($user);
    });

    // Expected: null, and nobody is signed in.
    it('returns nothing, without signing anyone in, when the real service rejects the password', function () {
        $request = Request::create('/admin/login', 'POST', ['email' => 'jane@example.com', 'password' => 'wrong-password']);
        $realService = Mockery::mock(RealAuthenticationService::class);
        $realService->shouldReceive('authenticate')->once()->andReturnNull();

        $proxy = new AuthenticationProxy($realService, new RateLimiter(Cache::store('array')));

        expect($proxy->authenticate($request))->toBeNull();
        $this->assertGuest();
    });
});

describe('AuthenticationProxy::throttleKeyFor (private)', function () {
    // Expected: the cache key holds the SHA-256 hash, never the email address itself.
    it('stores the counter under a hash, so the cache never holds the email address', function () {
        $proxy = new AuthenticationProxy(app(RealAuthenticationService::class), new RateLimiter(Cache::store('database')));

        $proxy->authenticate(Request::create('/admin/login', 'POST', ['email' => 'jane@example.com', 'password' => 'wrong-password']));

        $keys = DB::table('cache')->pluck('key')->implode(' ');
        expect($keys)->toContain('login-attempts:'.hash('sha256', 'jane@example.com'))
            ->not->toContain('jane@example.com');
    });

    // Expected: 5 failures as "JÄNE@example.com" lock out "jane@example.com" for 15
    // minutes.
    it('counts accented look-alikes of an address against the same address', function () {
        $this->freezeTime();
        User::factory()->employee()->create(['email' => 'jane@example.com']);
        failSignIn('JÄNE@example.com', 5);

        $response = $this->post(route('admin.login.store'), ['email' => 'jane@example.com', 'password' => 'password']);

        $response->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);
        $this->assertGuest();
    });
});

describe('AuthenticationProxy::throttleKey (private)', function () {
    // Expected: the 6th attempt without an email is refused.
    it('counts attempts that leave out the email address, so they cannot dodge the limit', function () {
        $proxy = app(AuthenticationProxy::class);
        $request = Request::create('/admin/login', 'POST', ['password' => 'guess']);

        foreach (range(1, 5) as $attempt) {
            $proxy->authenticate($request);
        }

        expect(fn () => $proxy->authenticate($request))->toThrow(ValidationException::class);
    });

    // Expected: after clearing, the next attempt is checked normally (returns null)
    // instead of being refused.
    it('reads the address from the request, so a cleared address can try again at once', function () {
        $proxy = app(AuthenticationProxy::class);
        $request = Request::create('/admin/login', 'POST', ['email' => 'jane@example.com', 'password' => 'wrong-password']);

        foreach (range(1, 5) as $attempt) {
            $proxy->authenticate($request);
        }
        $proxy->clearFailedAttempts('jane@example.com');

        expect($proxy->authenticate($request))->toBeNull();
    });
});

describe('AuthenticationProxy::refuse (private)', function () {
    // Expected: a ValidationException with status 429, a redirect to /admin/login and
    // an error on "email" only.
    it('answers with status 429 and a redirect to the staff sign-in page', function () {
        $proxy = app(AuthenticationProxy::class);
        $request = Request::create('/login', 'POST', ['email' => 'jane@example.com', 'password' => 'wrong-password']);

        foreach (range(1, 5) as $attempt) {
            $proxy->authenticate($request);
        }

        try {
            $proxy->authenticate($request);
            $this->fail('The sixth attempt was not refused.');
        } catch (ValidationException $exception) {
            expect($exception->status)->toBe(429)
                ->and($exception->redirectTo)->toBe(route('admin.login'))
                ->and(array_keys($exception->errors()))->toBe(['email']);
        }
    });

    // Expected: 7 failures produce 2 "Lockout" audit entries (attempts 6 and 7).
    it('audits every refused attempt, not only the first', function () {
        User::factory()->employee()->create(['email' => 'jane@example.com']);
        failSignIn('jane@example.com', 7);

        expect(ActivityLog::where('event', AuditEvent::Lockout)->count())->toBe(2);
    });
});
