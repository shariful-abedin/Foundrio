<?php

/*
 * Tests for App\Listeners\RecordAuthenticationActivity: writing sign-in, sign-out and
 * security events to the audit log.
 *
 * Run: php artisan test tests/Feature/Listeners/RecordAuthenticationActivityTest.php
 */

use App\Enums\AuditEvent;
use App\Listeners\RecordAuthenticationActivity;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\GenericUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

uses(RefreshDatabase::class);

/**
 * The listener, resolved from the container as Laravel would.
 */
function authActivityListener(): RecordAuthenticationActivity
{
    return app(RecordAuthenticationActivity::class);
}

describe('RecordAuthenticationActivity::handleLogin', function () {
    // Expected: last_login_at and last_login_ip are saved and one "Login" audit entry
    // names the user.
    it('stamps the sign-in time and IP address and records the sign-in against the user', function () {
        app('request')->server->set('REMOTE_ADDR', '203.0.113.5');
        $user = User::factory()->employee()->create(['last_login_at' => null, 'last_login_ip' => null]);

        authActivityListener()->handleLogin(new Login('web', $user, false));

        $user->refresh();
        $entry = ActivityLog::sole();
        expect($user->last_login_at)->not->toBeNull()
            ->and($user->last_login_ip)->toBe('203.0.113.5')
            ->and($entry->event)->toBe(AuditEvent::Login)
            ->and($entry->user_id)->toBe($user->id)
            ->and($entry->subject_id)->toBe($user->id)
            ->and($entry->subject_type)->toBe('user');
    });

    // Expected: no audit entry is written.
    it('ignores a signed-in identity that is not a Foundrio user', function () {
        authActivityListener()->handleLogin(new Login('web', new GenericUser(['id' => 99]), false));

        expect(ActivityLog::count())->toBe(0);
    });
});

describe('RecordAuthenticationActivity::handleFailed', function () {
    // Expected: the entry stores {"email": "someone@example.com"} and the password
    // appears nowhere.
    it('keeps only the lower-cased email address, never the submitted password', function () {
        authActivityListener()->handleFailed(new Failed('web', null, ['email' => 'Someone@Example.COM', 'password' => 'Secret-Passw0rd!']));

        $entry = ActivityLog::sole();
        expect($entry->event)->toBe(AuditEvent::LoginFailed)
            ->and($entry->properties)->toBe(['email' => 'someone@example.com'])
            ->and($entry->user_id)->toBeNull()
            ->and(json_encode($entry->getAttributes()))->not->toContain('Secret-Passw0rd!');
    });

    // Expected: the stored email is exactly 190 characters long.
    it('trims an oversized email address to 190 characters', function () {
        authActivityListener()->handleFailed(new Failed('web', null, ['email' => str_repeat('a', 300).'@example.com']));

        expect(ActivityLog::sole()->properties['email'])->toHaveLength(190);
    });

    // Expected: the entry's user_id is that user's id.
    it('links the attempt to the account when the email matched a user', function () {
        $user = User::factory()->admin()->create();

        authActivityListener()->handleFailed(new Failed('web', $user, ['email' => $user->email, 'password' => 'wrong']));

        expect(ActivityLog::sole()->user_id)->toBe($user->id);
    });
});

describe('RecordAuthenticationActivity::handleLockout', function () {
    // Expected: a "Lockout" entry with {"email": "locked@example.com"} and no user.
    it('records the lower-cased email address from the locked-out request, without an actor', function () {
        $request = Request::create('/admin/login', 'POST', ['email' => 'Locked@Example.com', 'password' => 'guess-123']);

        authActivityListener()->handleLockout(new Lockout($request));

        $entry = ActivityLog::sole();
        expect($entry->event)->toBe(AuditEvent::Lockout)
            ->and($entry->properties)->toBe(['email' => 'locked@example.com'])
            ->and($entry->user_id)->toBeNull();
    });

    // Expected: the audit entry stores {"email": ""}.
    it('records an empty email when the request did not send one', function () {
        authActivityListener()->handleLockout(new Lockout(Request::create('/admin/login', 'POST')));

        expect(ActivityLog::sole()->properties)->toBe(['email' => '']);
    });
});

describe('RecordAuthenticationActivity::handleLogout', function () {
    // Expected: one "Logout" entry, "Signed out", for the user.
    it('records the sign-out against the user', function () {
        $user = User::factory()->employee()->create();

        authActivityListener()->handleLogout(new Logout('web', $user));

        $entry = ActivityLog::sole();
        expect($entry->event)->toBe(AuditEvent::Logout)
            ->and($entry->user_id)->toBe($user->id)
            ->and($entry->description)->toBe('Signed out');
    });

    // Expected: no audit entry is written.
    it('ignores a signed-out identity that is not a Foundrio user', function () {
        authActivityListener()->handleLogout(new Logout('web', new GenericUser(['id' => 99])));

        expect(ActivityLog::count())->toBe(0);
    });
});

describe('RecordAuthenticationActivity::handlePasswordReset', function () {
    // Expected: one "PasswordReset" entry for the user.
    it('records that the password was reset with an emailed code', function () {
        $user = User::factory()->employee()->create();

        authActivityListener()->handlePasswordReset(new PasswordReset($user));

        $entry = ActivityLog::sole();
        expect($entry->event)->toBe(AuditEvent::PasswordReset)
            ->and($entry->user_id)->toBe($user->id)
            ->and($entry->description)->toBe('Password reset with an emailed verification code');
    });

    // Expected: no audit entry is written.
    it('ignores a reset for an identity that is not a Foundrio user', function () {
        authActivityListener()->handlePasswordReset(new PasswordReset(new GenericUser(['id' => 99])));

        expect(ActivityLog::count())->toBe(0);
    });
});

describe('RecordAuthenticationActivity::handleTwoFactorConfirmed', function () {
    // Expected: one "TwoFactorEnabled" entry whose actor and subject are the user.
    it('records that two-factor authentication was switched on, by and for the user', function () {
        $user = User::factory()->admin()->create();

        authActivityListener()->handleTwoFactorConfirmed(new TwoFactorAuthenticationConfirmed($user));

        $entry = ActivityLog::sole();
        expect($entry->event)->toBe(AuditEvent::TwoFactorEnabled)
            ->and($entry->user_id)->toBe($user->id)
            ->and($entry->subject_id)->toBe($user->id);
    });

    // Expected: firing Fortify's event writes the "TwoFactorEnabled" entry (the
    // listener is registered).
    it('runs when Fortify announces the confirmation', function () {
        $user = User::factory()->admin()->create();

        event(new TwoFactorAuthenticationConfirmed($user));

        $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::TwoFactorEnabled->value, 'user_id' => $user->id]);
    });
});

describe('RecordAuthenticationActivity::handleTwoFactorDisabled', function () {
    // Expected: one "TwoFactorDisabled" entry for the user.
    it('records that two-factor authentication was switched off, by and for the user', function () {
        $user = User::factory()->employee()->create();

        authActivityListener()->handleTwoFactorDisabled(new TwoFactorAuthenticationDisabled($user));

        $entry = ActivityLog::sole();
        expect($entry->event)->toBe(AuditEvent::TwoFactorDisabled)
            ->and($entry->user_id)->toBe($user->id)
            ->and($entry->description)->toBe('Two-factor authentication disabled');
    });

    // Expected: firing Fortify's event writes the "TwoFactorDisabled" entry.
    it('runs when Fortify announces that two-factor authentication was disabled', function () {
        $user = User::factory()->employee()->create();

        event(new TwoFactorAuthenticationDisabled($user));

        $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::TwoFactorDisabled->value, 'user_id' => $user->id]);
    });
});
