<?php

use App\Enums\AuditEvent;
use App\Enums\UserRole;
use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;

use function Pest\Laravel\post;

uses(RefreshDatabase::class);

/**
 * Request a code for the address and enter it, which unlocks the
 * new-password form. Requires Mail::fake().
 */
function verifyPasswordResetCode(string $email): TestResponse
{
    post(route('password.email'), ['email' => $email]);

    return post(route('password.verify.store'), ['code' => sentVerificationCode($email)]);
}

/**
 * @return array{password: string, password_confirmation: string}
 */
function newPasswordPayload(): array
{
    return ['password' => 'N3w-Secure-Passw0rd!', 'password_confirmation' => 'N3w-Secure-Passw0rd!'];
}

it('renders the forgot password form', function () {
    $response = $this->get(route('password.request'));

    $response->assertOk();
    $response->assertSee('action="'.route('password.email').'"', escape: false);
    $response->assertSee('name="email"', escape: false);
});

it('emails a 6-digit code to a registered address and asks for it', function () {
    Mail::fake();
    $user = User::factory()->employee()->create();

    $response = $this->post(route('password.email'), ['email' => $user->email]);

    $response->assertRedirect(route('password.verify'));
    $response->assertSessionHas('status', 'If an account exists for this email, a verification code has been sent.');
    Mail::assertSent(Mailable::class, fn (Mailable $mail): bool => $mail->hasTo($user->email)
        && $mail->hasSubject('Your '.config('site.name').' password reset code'));
    expect(sentVerificationCode($user->email))->toMatch('/^\d{6}$/');
});

it('gives the same answer for an unknown address without sending anything', function () {
    Mail::fake();

    $response = $this->post(route('password.email'), ['email' => 'nobody@example.com']);

    $response->assertRedirect(route('password.verify'));
    $response->assertSessionHas('status', 'If an account exists for this email, a verification code has been sent.');
    Mail::assertNothingSent();
});

it('renders the same code page whether or not the address has an account', function () {
    $this->post(route('password.email'), ['email' => 'nobody@example.com']);

    $response = $this->get(route('password.verify'));

    $response->assertOk();
    $response->assertSeeText('If an account exists for nobody@example.com, we sent it a 6-digit code. Enter it below to choose a new password.');
    $response->assertSee('name="code"', escape: false);
    $response->assertSee('action="'.route('password.verify.resend').'"', escape: false);
});

it('sends the visitor back to the start when no code was requested', function (string $method, string $route) {
    $response = $this->call($method, route($route), ['code' => '123456']);

    $response->assertRedirect(route('password.request'));
})->with([
    'code page' => ['GET', 'password.verify'],
    'code check' => ['POST', 'password.verify.store'],
    'resend' => ['POST', 'password.verify.resend'],
]);

it('answers a code for an unknown address exactly like a wrong code for a real one', function () {
    $this->post(route('password.email'), ['email' => 'nobody@example.com']);

    $response = $this->from(route('password.verify'))->post(route('password.verify.store'), ['code' => '000000']);

    $response->assertRedirect(route('password.verify'));
    $response->assertSessionHasErrors(['code' => 'The code is incorrect. You have 4 attempts left.']);
});

it('requires the code to be exactly six digits', function (string $code) {
    $this->post(route('password.email'), ['email' => 'nobody@example.com']);

    $response = $this->from(route('password.verify'))->post(route('password.verify.store'), ['code' => $code]);

    $response->assertSessionHasErrors(['code' => 'Enter the 6-digit code from the email.']);
})->with(['12345', '1234567', 'abcdef', '']);

it('rejects a wrong code and keeps the new password form locked', function () {
    Mail::fake();
    $user = User::factory()->employee()->create();
    $this->post(route('password.email'), ['email' => $user->email]);

    $response = $this->from(route('password.verify'))->post(route('password.verify.store'), ['code' => differentCode(sentVerificationCode($user->email))]);

    $response->assertSessionHasErrors(['code' => 'The code is incorrect. You have 4 attempts left.']);
    $this->get(route('password.reset'))->assertRedirect(route('password.request'));
});

it('rejects an expired code', function () {
    Mail::fake();
    $this->freezeTime();
    $user = User::factory()->employee()->create();
    $this->post(route('password.email'), ['email' => $user->email]);
    $code = sentVerificationCode($user->email);
    $this->travel(10)->minutes();
    $this->travel(1)->seconds();

    $response = $this->from(route('password.verify'))->post(route('password.verify.store'), ['code' => $code]);

    $response->assertSessionHasErrors(['code' => 'This code has expired. Please request a new code.']);
    $this->get(route('password.reset'))->assertRedirect(route('password.request'));
});

it('refuses even the right code after five wrong guesses', function () {
    Mail::fake();
    $user = User::factory()->employee()->create();
    $this->post(route('password.email'), ['email' => $user->email]);
    $code = sentVerificationCode($user->email);

    foreach (range(1, 5) as $guess) {
        $this->post(route('password.verify.store'), ['code' => differentCode($code)]);
    }

    $response = $this->from(route('password.verify'))->post(route('password.verify.store'), ['code' => $code]);

    $response->assertSessionHasErrors(['code' => 'Too many incorrect attempts. Please request a new code.']);
});

it('opens the new password form for the verified account once the right code is entered', function () {
    Mail::fake();
    $user = User::factory()->employee()->create();
    verifyPasswordResetCode($user->email)->assertRedirect(route('password.reset'));

    $response = $this->get(route('password.reset'));

    $response->assertOk();
    $response->assertSeeText($user->email);
    $response->assertSee('name="password"', escape: false);
    $response->assertSee('name="password_confirmation"', escape: false);
    $response->assertDontSee('name="token"', escape: false);
});

it('does not accept the same code a second time', function () {
    Mail::fake();
    $user = User::factory()->employee()->create();
    $this->post(route('password.email'), ['email' => $user->email]);
    $code = sentVerificationCode($user->email);
    $this->post(route('password.verify.store'), ['code' => $code]);
    $this->post(route('password.update'), newPasswordPayload());

    $response = $this->withSession(['password_reset.email' => $user->email])
        ->from(route('password.verify'))
        ->post(route('password.verify.store'), ['code' => $code]);

    $response->assertSessionHasErrors(['code' => 'This code is no longer valid. Please request a new code.']);
});

it('resets the password, invalidates remembered sessions and returns to sign-in', function () {
    Mail::fake();
    $user = User::factory()->employee()->withTemporaryPassword()->create();
    $previousRememberToken = $user->remember_token;
    verifyPasswordResetCode($user->email);

    $response = $this->post(route('password.update'), newPasswordPayload());

    $response->assertRedirect(route('admin.login'));
    $response->assertSessionHas('status', 'Your password has been reset. You can now sign in with your new password.');

    $user->refresh();
    expect($user->password)->not->toBe('N3w-Secure-Passw0rd!')
        ->and(Hash::check('N3w-Secure-Passw0rd!', $user->password))->toBeTrue()
        ->and($user->password_changed_at)->not->toBeNull()
        ->and($user->remember_token)->not->toBe($previousRememberToken);
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::PasswordReset->value, 'user_id' => $user->id]);
});

it('lets the user sign in with the new password but not the old one', function () {
    Mail::fake();
    $user = User::factory()->employee()->create();
    verifyPasswordResetCode($user->email);
    $this->post(route('password.update'), newPasswordPayload());

    $this->from(route('admin.login'))->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
    $this->assertGuest();

    $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'N3w-Secure-Passw0rd!']);

    $response->assertRedirect(route('employee.dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('lets staff reset their password and sends them to the staff sign-in form', function (Closure $createStaff) {
    Mail::fake();
    $staff = $createStaff();
    verifyPasswordResetCode($staff->email);

    $response = $this->post(route('password.update'), newPasswordPayload());

    $response->assertRedirect(route('admin.login'));
    expect(Hash::check('N3w-Secure-Passw0rd!', $staff->fresh()->password))->toBeTrue();
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->create()],
    'administrator' => [fn () => User::factory()->admin()->create()],
    'employee' => [fn () => User::factory()->employee()->create()],
]);

it('ends a sign-in lockout once the emailed code is entered, so the user can sign in at once', function () {
    Mail::fake();
    $this->freezeTime();
    $user = User::factory()->employee()->create();
    failSignIn($user->email, 5);
    $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);

    verifyPasswordResetCode($user->email)->assertRedirect(route('password.reset'));
    $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route('employee.dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('lets a locked-out user sign in with the new password straight after resetting it', function () {
    Mail::fake();
    $this->freezeTime();
    $user = User::factory()->employee()->create();
    failSignIn($user->email, 5);
    verifyPasswordResetCode($user->email);
    $this->post(route('password.update'), newPasswordPayload())->assertRedirect(route('admin.login'));

    $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'N3w-Secure-Passw0rd!']);

    $response->assertRedirect(route('employee.dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('lets locked-out staff sign in on the staff form straight after resetting their password', function (Closure $createStaff) {
    Mail::fake();
    $this->freezeTime();
    $staff = $createStaff();
    failSignIn($staff->email, 5, 'admin.login.store');
    verifyPasswordResetCode($staff->email);
    $this->post(route('password.update'), newPasswordPayload())->assertRedirect(route('admin.login'));

    $response = $this->post(route('admin.login.store'), ['email' => $staff->email, 'password' => 'N3w-Secure-Passw0rd!']);

    $response->assertRedirect(route($staff->role->homeRoute()));
    $this->assertAuthenticatedAs($staff);
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->create()],
    'administrator' => [fn () => User::factory()->admin()->create()],
    'employee' => [fn () => User::factory()->employee()->create()],
]);

it('clears a lockout that built up while the new password was being chosen', function () {
    Mail::fake();
    $this->freezeTime();
    $user = User::factory()->employee()->create();
    verifyPasswordResetCode($user->email);
    failSignIn($user->email, 5);

    $this->post(route('password.update'), newPasswordPayload());
    $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'N3w-Secure-Passw0rd!']);

    $response->assertRedirect(route('employee.dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('keeps the sign-in lockout when a wrong code is entered', function () {
    Mail::fake();
    $this->freezeTime();
    $user = User::factory()->employee()->create();
    failSignIn($user->email, 5);
    $this->post(route('password.email'), ['email' => $user->email]);
    $this->post(route('password.verify.store'), ['code' => differentCode(sentVerificationCode($user->email))]);

    $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);
    $this->assertGuest();
});

it('keeps the sign-in lockout when the new password is rejected', function () {
    Mail::fake();
    $this->freezeTime();
    $user = User::factory()->employee()->create();
    verifyPasswordResetCode($user->email);
    failSignIn($user->email, 5);
    $this->post(route('password.update'), ['password' => 'short', 'password_confirmation' => 'short']);

    $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

    $response->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);
    $this->assertGuest();
});

it('does not end the sign-in lockout of anyone else when a password is reset', function () {
    Mail::fake();
    $this->freezeTime();
    $user = User::factory()->employee()->create();
    $otherUser = User::factory()->employee()->create();
    failSignIn($user->email, 5);
    failSignIn($otherUser->email, 5);
    verifyPasswordResetCode($user->email);
    $this->post(route('password.update'), newPasswordPayload());

    $response = $this->post(route('admin.login.store'), ['email' => $otherUser->email, 'password' => 'password']);

    $response->assertSessionHasErrors(['email' => 'Too many failed login attempts. Please try again in 15 minutes.']);
    $this->assertGuest();
});

it('requires the new password and its confirmation to match', function () {
    Mail::fake();
    $user = User::factory()->employee()->create();
    verifyPasswordResetCode($user->email);

    $response = $this->from(route('password.reset'))->post(route('password.update'), [
        'password' => 'N3w-Secure-Passw0rd!',
        'password_confirmation' => 'Different-Passw0rd!',
    ]);

    $response->assertSessionHasErrors(['password' => 'The password field confirmation does not match.']);
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

it('rejects a new password that does not meet the password policy', function () {
    Mail::fake();
    $user = User::factory()->employee()->create();
    verifyPasswordResetCode($user->email);

    $response = $this->from(route('password.reset'))->post(route('password.update'), [
        'password' => 'short',
        'password_confirmation' => 'short',
    ]);

    $response->assertSessionHasErrors(['password' => 'The password field must be at least 12 characters.']);
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

it('does not let anyone choose a new password without a verified code', function (string $method) {
    $user = User::factory()->employee()->create();

    $response = $this->call($method, route('password.update'), newPasswordPayload());

    $response->assertRedirect(route('password.request'));
    $response->assertSessionHasErrors(['email' => 'Please verify your email address with a new code before choosing a password.']);
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
})->with(['GET', 'POST']);

it('locks the new password form again once the verified time has run out', function () {
    Mail::fake();
    $this->freezeTime();
    $user = User::factory()->employee()->create();
    verifyPasswordResetCode($user->email);
    $this->travel(10)->minutes();
    $this->travel(1)->seconds();

    $response = $this->post(route('password.update'), newPasswordPayload());

    $response->assertRedirect(route('password.request'));
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

it('does not send another code during the one-minute cooldown', function () {
    Mail::fake();
    $this->freezeTime();
    $user = User::factory()->employee()->create();
    $this->post(route('password.email'), ['email' => $user->email]);

    $response = $this->from(route('password.verify'))->post(route('password.verify.resend'));

    $response->assertSessionHasErrors(['resend' => 'Please wait 60 seconds before requesting another code.']);
    Mail::assertSentCount(1);
});

it('sends a new code after the cooldown that replaces the earlier one', function () {
    Mail::fake();
    $this->freezeTime();
    $user = User::factory()->employee()->create();
    $this->post(route('password.email'), ['email' => $user->email]);
    $this->travel(61)->seconds();
    $this->from(route('password.verify'))->post(route('password.verify.resend'))
        ->assertSessionHas('status', 'If an account exists for this email, a verification code has been sent.');

    $response = $this->post(route('password.verify.store'), ['code' => sentVerificationCode($user->email)]);

    Mail::assertSentCount(2);
    expect(VerificationCode::query()->where('email', $user->email)->count())->toBe(1);
    $response->assertRedirect(route('password.reset'));
});

it('applies the cooldown to unknown addresses too, so it reveals nothing', function () {
    $this->freezeTime();
    $this->post(route('password.email'), ['email' => 'nobody@example.com']);

    $response = $this->from(route('password.verify'))->post(route('password.verify.resend'));

    $response->assertSessionHasErrors(['resend' => 'Please wait 60 seconds before requesting another code.']);
});

it('never emails a code for a deactivated account', function () {
    Mail::fake();
    $user = User::factory()->employee()->inactive()->create();

    $response = $this->post(route('password.email'), ['email' => $user->email]);

    $response->assertSessionHas('status', 'If an account exists for this email, a verification code has been sent.');
    Mail::assertNothingSent();
});

it('never emails a code for an account with the retired User role, and answers as for any address', function () {
    Mail::fake();
    $user = User::factory()->create(['role' => UserRole::User]);

    $response = $this->post(route('password.email'), ['email' => $user->email]);

    $response->assertRedirect(route('password.verify'));
    $response->assertSessionHas('status', 'If an account exists for this email, a verification code has been sent.');
    Mail::assertNothingSent();
});

it('refuses to reset an account that was deactivated after its code was verified', function () {
    Mail::fake();
    $user = User::factory()->employee()->create();
    verifyPasswordResetCode($user->email);
    $user->forceFill(['is_active' => false])->save();

    $response = $this->post(route('password.update'), newPasswordPayload());

    $response->assertRedirect(route('password.request'));
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

it('keeps the role and status of the account, whatever the reset request sends', function (Closure $createUser, UserRole $role) {
    Mail::fake();
    $user = $createUser();
    verifyPasswordResetCode($user->email);

    $this->post(route('password.update'), [...newPasswordPayload(), 'role' => 'super_admin', 'is_active' => '0']);

    $user->refresh();
    expect($user->role)->toBe($role)
        ->and($user->is_active)->toBeTrue()
        ->and(Hash::check('N3w-Secure-Passw0rd!', $user->password))->toBeTrue();
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->create(), UserRole::SuperAdmin],
    'administrator' => [fn () => User::factory()->admin()->create(), UserRole::Admin],
    'employee' => [fn () => User::factory()->employee()->create(), UserRole::Employee],
]);

it('is not available to someone who is already signed in', function () {
    $user = User::factory()->employee()->create();

    $response = $this->actingAs($user)->get(route('password.request'));

    $response->assertRedirect();
    $this->assertAuthenticatedAs($user);
});
