<?php

use App\Enums\AuditEvent;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

it('forwards the old public sign-in page to the staff sign-in page', function () {
    $this->get(route('login'))->assertRedirect(route('admin.login'));
    $this->get('/login')->assertRedirect(route('admin.login'));
});

it('renders the staff sign-in form with a CSRF token and a password reset link, but no remember me', function () {
    $response = $this->get(route('admin.login'));

    $response->assertOk();
    $response->assertSee('name="_token"', escape: false);
    $response->assertSee('name="email"', escape: false);
    $response->assertSee('name="password"', escape: false);
    $response->assertDontSee('name="remember"', escape: false);
    $response->assertSee('href="'.route('password.request').'"', escape: false);
    $response->assertSee('<meta name="robots" content="noindex, nofollow">', escape: false);
});

it('does not expose the endpoints of authentication features that are switched off', function (string $method, string $uri) {
    $response = $this->call($method, $uri);

    $response->assertNotFound();
})->with([
    'registration form' => ['GET', '/register'],
    'registration' => ['POST', '/register'],
    'profile information update' => ['PUT', '/user/profile-information'],
    'email verification notice' => ['GET', '/email/verify'],
    'passkey sign-in' => ['GET', '/passkeys/login/options'],
]);

it('does not offer account creation', function () {
    $response = $this->get(route('admin.login'));

    $response->assertOk();
    $response->assertDontSeeText('Create an account');
});

it('never links to account creation, even if a registration route is added', function () {
    Route::get('/register', fn () => '')->name('register');
    app('router')->getRoutes()->refreshNameLookups();

    $response = $this->get(route('admin.login'));

    $response->assertDontSee('href="'.url('/register').'"', escape: false);
    $response->assertDontSeeText('Create an account');
});

it('escapes the previously entered email address', function () {
    $response = $this->withSession(['_old_input' => ['email' => '"><script>alert(1)</script>']])->get(route('admin.login'));

    $response->assertOk();
    $response->assertDontSee('<script>alert(1)</script>', escape: false);
    $response->assertSee('&lt;script&gt;', escape: false);
});

it('sends each role to its own area after signing in', function (User $user, string $home) {
    $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route($home));
    $this->assertAuthenticatedAs($user);
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->create(), 'super-admin.dashboard'],
    'administrator' => [fn () => User::factory()->admin()->create(), 'admin.dashboard'],
    'employee' => [fn () => User::factory()->employee()->create(), 'employee.dashboard'],
]);

it('refuses an account with the retired User role on every sign-in route, with the generic message', function (string $route) {
    $user = User::factory()->create(['role' => UserRole::User]);

    $response = $this->from(route('admin.login'))->post(route($route), ['email' => $user->email, 'password' => 'password']);

    $response->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
    $this->assertGuest();
})->with(['staff sign-in form' => 'admin.login.store', 'Fortify sign-in endpoint' => 'login.store']);

it('records the sign-in on the account and in the audit log', function () {
    $user = User::factory()->employee()->create();

    $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    expect($user->fresh()->last_login_at)->not->toBeNull();
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::Login->value, 'user_id' => $user->id]);
});

it('takes the role from the account and ignores a role sent with the credentials', function () {
    $user = User::factory()->employee()->create();

    $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password', 'role' => 'admin']);

    $response->assertRedirect(route('employee.dashboard'));
    expect($user->fresh()->role)->toBe(UserRole::Employee);
});

it('accepts the email address in any letter case', function () {
    $user = User::factory()->employee()->create(['email' => 'jane@example.com']);

    $this->post(route('admin.login.store'), ['email' => 'Jane@Example.COM', 'password' => 'password']);

    $this->assertAuthenticatedAs($user);
});

it('rejects invalid credentials with the same message whether or not the email is registered', function (string $email) {
    User::factory()->employee()->create(['email' => 'jane@example.com']);

    $response = $this->from(route('admin.login'))->post(route('admin.login.store'), ['email' => $email, 'password' => 'wrong-password']);

    $response->assertRedirect(route('admin.login'));
    $response->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
    $this->assertGuest();
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::LoginFailed->value]);
})->with([
    'registered email' => 'jane@example.com',
    'unknown email' => 'nobody@example.com',
]);

it('does not send the submitted password back to the form', function () {
    $user = User::factory()->employee()->create();

    $this->from(route('admin.login'))->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'wrong-password']);

    expect(session()->getOldInput('email'))->toBe($user->email)
        ->and(session()->getOldInput('password'))->toBeNull();
});

it('rejects a deactivated account with the generic credentials message', function () {
    $user = User::factory()->employee()->inactive()->create();

    $response = $this->from(route('admin.login'))->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
    $this->assertGuest();
});

it('requires an email address and a password', function () {
    $response = $this->from(route('admin.login'))->post(route('admin.login.store'));

    $response->assertSessionHasErrors([
        'email' => 'Enter your email address.',
        'password' => 'Enter your password.',
    ]);
});

it('rejects a malformed email address', function () {
    $response = $this->from(route('admin.login'))->post(route('admin.login.store'), ['email' => 'not-an-email', 'password' => 'password']);

    $response->assertSessionHasErrors(['email' => 'Enter a valid email address.']);
});

it('locks sign-in after five failed attempts, even with the right password, and audits the lockout', function () {
    $this->freezeTime();
    $user = User::factory()->employee()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'wrong-password']);
    }

    $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route('admin.login'));
    $response->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);
    $this->assertGuest();
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::Lockout->value]);
});

it('never remembers a sign-in, even when a request asks to', function (string $route) {
    $user = User::factory()->employee()->create();

    $response = $this->post(route($route), ['email' => $user->email, 'password' => 'password', 'remember' => '1']);

    $this->assertAuthenticatedAs($user);
    $response->assertCookieMissing(Auth::guard('web')->getRecallerName());
})->with(['staff sign-in form' => 'admin.login.store', 'Fortify sign-in endpoint' => 'login.store']);

it('does not set a remember-me cookie unless asked to', function () {
    $user = User::factory()->employee()->create();

    $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertCookieMissing(Auth::guard('web')->getRecallerName());
});

it('returns the user to a page they requested within their own area', function () {
    $user = User::factory()->admin()->create();

    $response = $this->withSession(['url.intended' => url('/admin/reports')])
        ->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(url('/admin/reports'));
});

it('ignores a requested page outside the user\'s own area', function (User $user, string $intended, string $home) {
    $response = $this->withSession(['url.intended' => url($intended)])
        ->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route($home));
})->with([
    'another role\'s area' => [fn () => User::factory()->employee()->create(), '/admin/reports', 'employee.dashboard'],
    'a path that only starts like the area' => [fn () => User::factory()->admin()->create(), '/administrators', 'admin.dashboard'],
]);

it('asks for a two-factor code before signing in an account that uses two-factor authentication', function () {
    $user = User::factory()->employee()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route('two-factor.login'));
    $this->assertGuest();
});

it('renders the two-factor challenge for a user who passed the password step', function () {
    $user = User::factory()->employee()->create();

    $response = $this->withSession(['login.id' => $user->id])->get(route('two-factor.login'));

    $response->assertOk();
    $response->assertSee('name="code"', escape: false);
    $response->assertSee('name="recovery_code"', escape: false);
});

it('sends a signed-in user from the sign-in page to their own area', function () {
    $user = User::factory()->employee()->create();

    $response = $this->actingAs($user)->get(route('login'));

    $response->assertRedirect(route('employee.dashboard'));
});

it('signs out other sessions once the password has changed', function () {
    $user = User::factory()->employee()->create();
    $this->actingAs($user)->get(route('employee.dashboard'))->assertOk();
    $user->forceFill(['password' => 'N3w-Secure-Passw0rd!'])->save();

    $response = $this->get(route('employee.dashboard'));

    $response->assertRedirect(route('admin.login'));
    $this->assertGuest();
});

it('signs the user out and audits it', function () {
    $user = User::factory()->employee()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect('/');
    $this->assertGuest();
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::Logout->value, 'user_id' => $user->id]);
});
