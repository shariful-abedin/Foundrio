<?php

/*
 * Tests for App\Services\ActivityLogger: writing audit-log entries and hiding secrets
 * in them.
 *
 * Run: php artisan test tests/Feature/Services/ActivityLoggerTest.php
 */

use App\Enums\AuditEvent;
use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('ActivityLogger::log', function () {
    // Expected: the entry holds the event, the task as subject, IP 198.51.100.20, user
    // agent "FoundrioTest/1.0" and the signed-in admin.
    it('records the event, its subject, the request IP and user agent, and the signed-in user as actor', function () {
        $administrator = User::factory()->admin()->create();
        $task = Task::factory()->create();
        $this->actingAs($administrator);
        // Outside an HTTP request the container's request has no user resolver; the kernel adds one for real requests.
        app('request')->setUserResolver(fn (): ?User => auth()->user());
        app('request')->server->set('REMOTE_ADDR', '198.51.100.20');
        app('request')->headers->set('User-Agent', 'FoundrioTest/1.0');

        $entry = app(ActivityLogger::class)->log(AuditEvent::TaskUpdated, 'Updated the task', $task);

        expect($entry->fresh())
            ->event->toBe(AuditEvent::TaskUpdated)
            ->description->toBe('Updated the task')
            ->user_id->toBe($administrator->id)
            ->subject_type->toBe('task')
            ->subject_id->toBe($task->id)
            ->ip_address->toBe('198.51.100.20')
            ->user_agent->toBe('FoundrioTest/1.0')
            ->properties->toBeNull();
    });

    // Expected: the given actor is used; with nobody signed in, user_id is null.
    it('prefers an explicit actor and records no actor at all when nobody is signed in', function () {
        $actor = User::factory()->employee()->create();
        $this->actingAs(User::factory()->admin()->create());

        $withActor = app(ActivityLogger::class)->log(AuditEvent::Login, 'Signed in', $actor, actor: $actor);
        auth()->logout();
        $anonymous = app(ActivityLogger::class)->log(AuditEvent::Lockout, 'Too many sign-in attempts');

        expect($withActor->user_id)->toBe($actor->id)
            ->and($anonymous->user_id)->toBeNull()
            ->and($anonymous->subject_type)->toBeNull();
    });

    // Expected: a 400-character description is stored as its first 250 characters
    // followed by "...".
    it('shortens a description longer than 250 characters', function () {
        $entry = app(ActivityLogger::class)->log(AuditEvent::TaskCreated, str_repeat('x', 400));

        expect(ActivityLog::find($entry->id)->description)->toBe(str_repeat('x', 250).'...');
    });
});

describe('ActivityLogger::redact (private, via log)', function () {
    // Expected: password, api_key and session_id become "[redacted]", even when nested;
    // other values are kept.
    it('replaces sensitive values with [redacted], however deeply they are nested', function () {
        $entry = app(ActivityLogger::class)->log(AuditEvent::TaskUpdated, 'Changed settings', properties: [
            'email' => 'jane@example.com',
            'password' => 'Secret-Passw0rd!',
            'meta' => ['api_key' => 'abc123', 'note' => 'kept', 'deeper' => ['session_id' => 'xyz']],
        ]);

        expect(ActivityLog::find($entry->id)->properties)->toBe([
            'email' => 'jane@example.com',
            'password' => '[redacted]',
            'meta' => ['api_key' => '[redacted]', 'note' => 'kept', 'deeper' => ['session_id' => '[redacted]']],
        ]);
    });

    // Expected: lists and harmless values are kept, even if the text mentions
    // "password".
    it('judges by the key, keeping list values and ordinary values that merely mention a secret', function () {
        $entry = app(ActivityLogger::class)->log(AuditEvent::TaskAssigned, 'Assigned', properties: [
            'assignee_ids' => [4, 7],
            'note' => 'asked to reset the password',
        ]);

        expect(ActivityLog::find($entry->id)->properties)->toBe([
            'assignee_ids' => [4, 7],
            'note' => 'asked to reset the password',
        ]);
    });
});

describe('ActivityLogger::isSensitiveKey (private, via log)', function () {
    // Expected: keys such as Password, remember_token, API_KEY and Authorization are
    // redacted.
    it('treats any key containing a sensitive fragment as sensitive, whatever its case', function (string $key) {
        $entry = app(ActivityLogger::class)->log(AuditEvent::TaskUpdated, 'Changed', properties: [$key => 'value']);

        expect(ActivityLog::find($entry->id)->properties[$key])->toBe('[redacted]');
    })->with(['Password', 'new_password_confirmation', 'remember_token', 'two_factor_secret', 'recovery_codes', 'API_KEY', 'apikey', 'Authorization', 'cookie_value', 'session']);

    // Expected: email, from, to, previous_deadline and similar keys keep their values.
    it('leaves the keys the application really logs untouched', function (string $key) {
        $entry = app(ActivityLogger::class)->log(AuditEvent::TaskUpdated, 'Changed', properties: [$key => 'value']);

        expect(ActivityLog::find($entry->id)->properties[$key])->toBe('value');
    })->with(['email', 'from', 'to', 'previous_deadline', 'submission_id', 'comment_id', 'files']);
});
