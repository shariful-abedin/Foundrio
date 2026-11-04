<?php

use App\Enums\AuditEvent;
use App\Models\User;
use App\Services\Auth\AuthenticationProxy;
use App\Services\Auth\AuthenticationService;
use App\Services\Auth\RealAuthenticationService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Submit the sign-in form with a wrong password the given number of times.
 */
function failSignIn(string $email, int $times, string $route = 'login.store'): void
{
    foreach (range(1, $times) as $attempt) {
        test()->post(route($route), ['email' => $email, 'password' => 'wrong-password']);
    }
}

it('resolves the authentication service to the proxy', function () {
    expect(app(AuthenticationService::class))->toBeInstanceOf(AuthenticationProxy::class)
        ->and(AuthenticationProxy::MAX_FAILED_ATTEMPTS)->toBe(5);
});

it('signs in with the correct password', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route('account.dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('still checks the password on the fifth attempt after four failed attempts', function () {
    $user = User::factory()->create();
    failSignIn($user->email, 4);

    $response = $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route('account.dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('blocks the sixth attempt after five wrong passwords, even with the right password, and audits it', function () {
    $this->freezeTime();
    $user = User::factory()->create();
    failSignIn($user->email, 5);

    $response = $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);
    $this->assertGuest();
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::Lockout->value]);
});

it('stops blocked attempts before they reach the real authentication service', function () {
    $realService = $this->spy(RealAuthenticationService::class);

    foreach (range(1, 6) as $attempt) {
        $this->post(route('login.store'), ['email' => 'jane@example.com', 'password' => 'password']);
    }

    $realService->shouldHaveReceived('authenticate')->times(5);
});

it('locks out an email address the same way whether or not it belongs to an account', function (string $email) {
    $this->freezeTime();
    User::factory()->create(['email' => 'jane@example.com']);
    failSignIn($email, 5);

    $response = $this->post(route('login.store'), ['email' => $email, 'password' => 'password']);

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);
})->with([
    'registered email' => 'jane@example.com',
    'unknown email' => 'nobody@example.com',
]);

it('returns 429 with the lockout message to a JSON client', function () {
    $this->freezeTime();
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->postJson(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password']);
    }

    $response = $this->postJson(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertTooManyRequests();
    $response->assertJsonValidationErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);
    $this->assertGuest();
});

it('keeps the lock when the browser starts a new session', function () {
    $this->freezeTime();
    $user = User::factory()->create();
    failSignIn($user->email, 5);
    $this->flushSession();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $this->assertGuest();
});

it('keeps counting failed attempts for an email address when they come from different IP addresses', function () {
    $this->freezeTime();
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->withServerVariables(['REMOTE_ADDR' => "203.0.113.{$attempt}"])
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password']);
    }

    $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
        ->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);
    $this->assertGuest();
});

it('starts counting from zero again after a successful login', function () {
    $user = User::factory()->create();
    failSignIn($user->email, 4);
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('account.dashboard'));
    $this->post(route('logout'));
    failSignIn($user->email, 4);

    $response = $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route('account.dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('keeps a separate count for each user', function () {
    $this->freezeTime();
    $lockedOut = User::factory()->create();
    $otherUser = User::factory()->create();
    failSignIn($lockedOut->email, 5);

    $response = $this->post(route('login.store'), ['email' => $otherUser->email, 'password' => 'password']);

    $response->assertRedirect(route('account.dashboard'));
    $this->assertAuthenticatedAs($otherUser);
});

it('does not clear the count of an email address when a different user logs in', function () {
    $this->freezeTime();
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    failSignIn($user->email, 5);
    $this->post(route('login.store'), ['email' => $otherUser->email, 'password' => 'password'])->assertRedirect(route('account.dashboard'));
    $this->post(route('logout'));

    $response = $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);
    $this->assertGuest();
});

it('keeps refusing logins until fifteen minutes after the first failed attempt', function () {
    $this->freezeTime();
    $user = User::factory()->create();
    failSignIn($user->email, 5);
    $this->travel(14)->minutes();

    $response = $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 1 minute.']);
    $this->assertGuest();
});

it('allows logging in again fifteen minutes after the first failed attempt', function () {
    $this->freezeTime();
    $user = User::factory()->create();
    failSignIn($user->email, 5);
    $this->travel(15)->minutes();

    $response = $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route('account.dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('guards the staff sign-in form too and sends the locked-out user back to it', function () {
    $this->freezeTime();
    $employee = User::factory()->employee()->create();
    failSignIn($employee->email, 5, 'admin.login.store');

    $response = $this->post(route('admin.login.store'), ['email' => $employee->email, 'password' => 'password']);

    $response->assertRedirect(route('admin.login'));
    $response->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);
    $this->assertGuest();
});
