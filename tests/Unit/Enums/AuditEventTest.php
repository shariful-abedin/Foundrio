<?php

/*
 * Tests for App\Enums\AuditEvent: the names and groups of entries in the audit
 * (activity) log.
 *
 * Run: php artisan test tests/Unit/Enums/AuditEventTest.php
 */

use App\Enums\AuditEvent;

describe('AuditEvent::label', function () {
    // Expected: "auth.login" reads "Auth — login", "task.status_changed" reads "Task —
    // status changed", and so on.
    it('turns the stored event code into readable words', function (AuditEvent $event, string $label) {
        expect($event->label())->toBe($label);
    })->with([
        [AuditEvent::Login, 'Auth — login'],
        [AuditEvent::LoginFailed, 'Auth — login failed'],
        [AuditEvent::TaskStatusChanged, 'Task — status changed'],
        [AuditEvent::TransactionVoided, 'Finance — transaction voided'],
    ]);

    // Expected: every event label starts with a capital letter and contains no "." or
    // "_".
    it('starts every label with a capital letter and contains no raw separators', function (AuditEvent $event) {
        $label = $event->label();

        expect($label[0])->toBe(strtoupper($label[0]))
            ->and($label)->not->toContain('.')
            ->and($label)->not->toContain('_');
    })->with(AuditEvent::cases());
});

describe('AuditEvent::group', function () {
    // Expected: Lockout → "auth", EmployeeCreated → "employee", ProjectTeamChanged →
    // "project", InquiryDeleted → "inquiry".
    it('returns the area before the dot', function (AuditEvent $event, string $group) {
        expect($event->group())->toBe($group);
    })->with([
        [AuditEvent::Lockout, 'auth'],
        [AuditEvent::EmployeeCreated, 'employee'],
        [AuditEvent::ProjectTeamChanged, 'project'],
        [AuditEvent::InquiryDeleted, 'inquiry'],
    ]);

    // Expected: for every event, the group is the part of the code before the dot,
    // without the dot.
    it('never includes the dot or the action part', function (AuditEvent $event) {
        expect($event->group())->not->toContain('.')
            ->and(str_starts_with($event->value, $event->group().'.'))->toBeTrue();
    })->with(AuditEvent::cases());
});

describe('AuditEvent::groupOptions', function () {
    // Expected: exactly the eight filter groups, from "Sign-in & security" to
    // "Inquiries", in that order.
    it('offers every filterable area with a readable label', function () {
        expect(AuditEvent::groupOptions())->toBe([
            'auth' => 'Sign-in & security',
            'admin' => 'Administrator accounts',
            'employee' => 'Employee accounts',
            'designation' => 'Designations',
            'project' => 'Projects',
            'task' => 'Tasks',
            'finance' => 'Finance',
            'inquiry' => 'Inquiries',
        ]);
    });

    // Expected: no filter group exists that no event belongs to.
    it('only offers groups that real events belong to', function () {
        $usedGroups = collect(AuditEvent::cases())->map->group()->unique();

        expect(array_diff(array_keys(AuditEvent::groupOptions()), $usedGroups->all()))->toBe([]);
    });
});

describe('AuditEvent::isSecurityEvent', function () {
    // Expected: true for login, failed login, lockout, password reset and two-factor
    // disabled.
    it('flags every sign-in and account security event', function (AuditEvent $event) {
        expect($event->isSecurityEvent())->toBeTrue();
    })->with([AuditEvent::Login, AuditEvent::LoginFailed, AuditEvent::Lockout, AuditEvent::PasswordReset, AuditEvent::TwoFactorDisabled]);

    // Expected: false for task, project, finance and inquiry events.
    it('does not flag business events', function (AuditEvent $event) {
        expect($event->isSecurityEvent())->toBeFalse();
    })->with([AuditEvent::TaskCreated, AuditEvent::ProjectDeleted, AuditEvent::TransactionRecorded, AuditEvent::InquiryStatusChanged]);
});
