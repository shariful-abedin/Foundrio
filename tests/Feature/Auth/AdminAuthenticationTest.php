<?php

use App\Enums\AuditEvent;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the staff sign-in form with a CSRF token and no remember-me option', function () {
    $response = $this->get(route('admin.login'));

    $response->assertOk();
    $response->assertSeeText('Staff sign in');
    $response->assertSee('href="'.route('password.request').'"', escape: false);
    $response->assertSee('action="'.route('admin.login.store').'"', escape: false);
    $response->assertSee('name="_token"', escape: false);
    $response->assertSee('<meta name="robots" content="noindex, nofollow">', escape: false);
    $response->assertDontSee('name="remember"', escape: false);
});

it('sends guests from any admin page to the admin sign-in page', function (string $method, string $path) {
    $inquiry = Inquiry::factory()->create();

    $response = $this->call($method, str_replace('{inquiry}', (string) $inquiry->id, $path), ['status' => 'completed', 'confirm_deletion' => '1']);

    $response->assertRedirect(route('admin.login'));
    $this->assertGuest();
    expect($inquiry->fresh())->status->value->toBe('new')->trashed()->toBeFalse();
})->with([
    'admin area root' => ['GET', '/admin'],
    'dashboard' => ['GET', '/admin/dashboard'],
    'inquiry list' => ['GET', '/admin/inquiries'],
    'inquiry details' => ['GET', '/admin/inquiries/{inquiry}'],
    'status update' => ['PATCH', '/admin/inquiries/{inquiry}/status'],
    'deletion' => ['DELETE', '/admin/inquiries/{inquiry}'],
]);

// The Super Admin dashboard greets by time of day and first name, so the clock is fixed to the morning.
it('signs each staff role in on the same page and opens the dashboard of its role', function (User $user, string $dashboardPath, string $heading) {
    $this->travelTo(now()->setTime(9, 0));

    $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(url($dashboardPath));
    $this->assertAuthenticatedAs($user);
    $this->get($dashboardPath)->assertOk()->assertSeeText(strtr($heading, [':name' => $user->name, ':first' => strtok($user->name, ' ')]));
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->create(), '/super-admin/dashboard', 'Good morning, :first'],
    'administrator' => [fn () => User::factory()->admin()->create(), '/admin/dashboard', 'Welcome, :name'],
    'employee' => [fn () => User::factory()->managedBy(null)->create(), '/employee/dashboard', 'Welcome, :name'],
]);

it('takes the role from the account, ignoring a role sent with the sign-in form', function () {
    $employee = User::factory()->employee()->create();

    $response = $this->post(route('admin.login.store'), ['email' => $employee->email, 'password' => 'password', 'role' => 'super_admin']);

    $response->assertRedirect(route('employee.dashboard'));
    expect($employee->fresh()->role->value)->toBe('employee');
});

it('does not return an employee to an admin page they asked for before signing in', function () {
    $employee = User::factory()->employee()->create();

    $this->get(route('admin.employees.index'))->assertRedirect(route('admin.login'));
    $response = $this->post(route('admin.login.store'), ['email' => $employee->email, 'password' => 'password']);

    $response->assertRedirect(route('employee.dashboard'));
});

it('returns an administrator to the admin page they asked for before signing in', function () {
    $admin = User::factory()->admin()->create();

    $this->get(route('admin.inquiries.index'))->assertRedirect(route('admin.login'));
    $response = $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'password']);

    $response->assertRedirect(route('admin.inquiries.index'));
});

it('starts a new session when the administrator signs in', function () {
    $admin = User::factory()->admin()->create();
    $this->get(route('admin.login'));
    $sessionIdBeforeSignIn = session()->getId();

    $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'password']);

    expect(session()->getId())->not->toBe($sessionIdBeforeSignIn);
});

it('keeps an employee who signs in on the staff page out of the admin panel', function () {
    $employee = User::factory()->employee()->create();
    $inquiry = Inquiry::factory()->create();

    $this->post(route('admin.login.store'), ['email' => $employee->email, 'password' => 'password'])
        ->assertRedirect(route('employee.dashboard'));

    $this->get(route('admin.dashboard'))->assertForbidden();
    $this->get(route('admin.inquiries.index'))->assertForbidden();
    $this->get(route('admin.inquiries.show', $inquiry))->assertForbidden();
    $this->patch(route('admin.inquiries.status', $inquiry), ['status' => 'completed'])->assertForbidden();
    $this->delete(route('admin.inquiries.destroy', $inquiry), ['confirm_deletion' => '1'])->assertForbidden();
    expect($inquiry->fresh())->status->value->toBe('new')->trashed()->toBeFalse();
});

it('rejects accounts that are not staff with the generic credentials message', function () {
    $user = User::factory()->create();

    $response = $this->from(route('admin.login'))
        ->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route('admin.login'));
    $response->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
    $this->assertGuest();
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::LoginFailed->value]);
});

it('rejects a deactivated staff account with the generic credentials message', function (User $user) {
    $response = $this->from(route('admin.login'))
        ->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
    $this->assertGuest();
})->with([
    'super administrator' => fn () => User::factory()->superAdmin()->inactive()->create(),
    'administrator' => fn () => User::factory()->admin()->inactive()->create(),
    'employee' => fn () => User::factory()->employee()->inactive()->create(),
]);

it('rejects a wrong password on the admin sign-in form', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->from(route('admin.login'))
        ->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'wrong-password']);

    $response->assertRedirect(route('admin.login'));
    $response->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
    $this->assertGuest();
});

it('locks the admin sign-in after five failed attempts, even with the right password', function () {
    $this->freezeTime();
    $admin = User::factory()->admin()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'wrong-password']);
    }

    $response = $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'password']);

    $response->assertRedirect(route('admin.login'));
    $response->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);
    $this->assertGuest();
});

it('always opens the sign-in page at /admin, even for someone already signed in', function (User $user) {
    $this->actingAs($user)->get('/admin')->assertRedirect(route('admin.login'));

    $response = $this->actingAs($user)->get(route('admin.login'));

    $response->assertOk();
    $response->assertSee('action="'.route('admin.login.store').'"', escape: false);
    $response->assertSeeText("You are signed in as {$user->name}. Signing in here signs you out of that account first.");
    $this->assertAuthenticatedAs($user);
})->with([
    'super administrator' => fn () => User::factory()->superAdmin()->create(),
    'administrator' => fn () => User::factory()->admin()->create(),
    'employee' => fn () => User::factory()->managedBy(null)->create(),
]);

it('signs out whoever is signed in before signing the next person in', function () {
    $admin = User::factory()->admin()->create();
    $employee = User::factory()->managedBy(null)->create();

    $response = $this->actingAs($admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('admin.login.store'), ['email' => $employee->email, 'password' => 'password']);

    $response->assertRedirect(route('employee.dashboard'));
    $this->assertAuthenticatedAs($employee);
    expect(session()->has('auth.password_confirmed_at'))->toBeFalse();
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::Logout->value, 'user_id' => $admin->id]);
});

it('leaves nobody signed in when the next sign-in fails', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)
        ->from(route('admin.login'))
        ->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'wrong-password']);

    $response->assertRedirect(route('admin.login'));
    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('signs the administrator out, clears the session and renews the CSRF token', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)
        ->withSession(['_token' => 'token-before-sign-out', 'unrelated' => 'value'])
        ->post(route('admin.logout'));

    $response->assertRedirect(route('admin.login'));
    $response->assertSessionHas('status', 'You have been signed out.');
    $this->assertGuest();
    expect(session()->token())->not->toBe('token-before-sign-out')
        ->and(session()->has('unrelated'))->toBeFalse();
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::Logout->value, 'user_id' => $admin->id]);
});

it('only signs out through a POST request', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/logout')->assertMethodNotAllowed();

    $this->assertAuthenticatedAs($admin);
});
