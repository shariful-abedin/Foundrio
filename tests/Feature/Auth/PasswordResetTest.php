<?php

use App\Enums\AuditEvent;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

it('renders the forgot password form', function () {
    $response = $this->get(route('password.request'));

    $response->assertOk();
    $response->assertSee('action="'.route('password.email').'"', escape: false);
    $response->assertSee('name="email"', escape: false);
});

it('emails a reset link to a registered address', function () {
    Notification::fake();
    $user = User::factory()->create();

    $response = $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email]);

    $response->assertRedirect(route('password.request'));
    $response->assertSessionHas('status', 'If an account exists for that email address, a password reset link has been sent.');
    Notification::assertSentTo($user, ResetPassword::class);
});

it('gives the same answer for an unknown address without sending anything', function () {
    Notification::fake();

    $response = $this->from(route('password.request'))->post(route('password.email'), ['email' => 'nobody@example.com']);

    $response->assertRedirect(route('password.request'));
    $response->assertSessionHas('status', 'If an account exists for that email address, a password reset link has been sent.');
    Notification::assertNothingSent();
});

it('renders the reset form with the token and email address from the link', function () {
    $response = $this->get(route('password.reset', ['token' => 'reset-token', 'email' => 'jane@example.com']));

    $response->assertOk();
    $response->assertSee('name="token" value="reset-token"', escape: false);
    $response->assertSee('value="jane@example.com"', escape: false);
});

it('resets the password, invalidates remembered sessions and returns to sign-in', function () {
    $user = User::factory()->withTemporaryPassword()->create();
    $previousRememberToken = $user->remember_token;
    $token = Password::broker()->createToken($user);

    $response = $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'N3w-Secure-Passw0rd!',
        'password_confirmation' => 'N3w-Secure-Passw0rd!',
    ]);

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('status', 'Your password has been reset.');

    $user->refresh();
    expect(Hash::check('N3w-Secure-Passw0rd!', $user->password))->toBeTrue()
        ->and($user->password_changed_at)->not->toBeNull()
        ->and($user->remember_token)->not->toBe($previousRememberToken);
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::PasswordReset->value, 'user_id' => $user->id]);
});

it('rejects a new password that does not meet the password policy', function () {
    $user = User::factory()->create();
    $token = Password::broker()->createToken($user);

    $response = $this->from(route('password.reset', ['token' => $token]))->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'short',
        'password_confirmation' => 'short',
    ]);

    $response->assertSessionHasErrors(['password' => 'The password field must be at least 12 characters.']);
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});
