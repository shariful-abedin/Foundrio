<?php

/*
 * Tests for App\Enums\UserRole: role names, home pages, URL areas and staff checks.
 *
 * Run: php artisan test tests/Unit/Enums/UserRoleTest.php
 */

use App\Enums\UserRole;

describe('UserRole::label', function () {
    // Expected: "Super Admin", "Administrator" and "Employee".
    it('names every staff role for display', function (UserRole $role, string $label) {
        expect($role->label())->toBe($label);
    })->with([
        [UserRole::SuperAdmin, 'Super Admin'],
        [UserRole::Admin, 'Administrator'],
        [UserRole::Employee, 'Employee'],
    ]);

    // Expected: the retired role is still labelled "User".
    it('still names the retired User role, so old records display', function () {
        expect(UserRole::User->label())->toBe('User');
    });
});

describe('UserRole::homeRoute', function () {
    // Expected: "super-admin.dashboard" for super admins, "admin.dashboard" for admins.
    it('sends each administrator role to its own dashboard', function (UserRole $role, string $route) {
        expect($role->homeRoute())->toBe($route);
    })->with([
        [UserRole::SuperAdmin, 'super-admin.dashboard'],
        [UserRole::Admin, 'admin.dashboard'],
    ]);

    // Expected: the home route is "employee.dashboard".
    it('sends employees to their own dashboard', function () {
        expect(UserRole::Employee->homeRoute())->toBe('employee.dashboard');
    });

    // Expected: the home route is "admin.login".
    it('sends the retired User role only to the sign-in page', function () {
        expect(UserRole::User->homeRoute())->toBe('admin.login');
    });
});

describe('UserRole::areaPath', function () {
    // Expected: "super-admin" for super admins, "admin" for admins, "employee" for employees.
    it('gives administrators and employees their URL prefix', function (UserRole $role, string $path) {
        expect($role->areaPath())->toBe($path);
    })->with([
        [UserRole::SuperAdmin, 'super-admin'],
        [UserRole::Admin, 'admin'],
        [UserRole::Employee, 'employee'],
    ]);

    // Expected: a LogicException "The retired User role has no area."
    it('refuses the retired User role, which has no area', function () {
        UserRole::User->areaPath();
    })->throws(LogicException::class, 'The retired User role has no area.');
});

describe('UserRole::taskRoute', function () {
    // Expected: returns the route name "employee.tasks.show".
    it('opens tasks in the employee area for employees', function () {
        expect(UserRole::Employee->taskRoute())->toBe('employee.tasks.show');
    });

    // Expected: "admin.tasks.show" for super admin, admin and the retired User role.
    it('opens tasks in the admin area for every other role', function (UserRole $role) {
        expect($role->taskRoute())->toBe('admin.tasks.show');
    })->with([UserRole::SuperAdmin, UserRole::Admin, UserRole::User]);
});

describe('UserRole::workspacePaths', function () {
    // Expected: [own area, "workspace"] for admins and employees.
    it('lets staff return to their own area and the shared workspace', function (UserRole $role, string $area) {
        expect($role->workspacePaths())->toBe([$area, UserRole::SHARED_WORKSPACE_PATH]);
    })->with([
        [UserRole::Admin, 'admin'],
        [UserRole::Employee, 'employee'],
    ]);

    // Expected: ["super-admin", "admin", "workspace"], since super admins also use the admin panel.
    it('lets super admins return to their own panel, the admin panel and the shared workspace', function () {
        expect(UserRole::SuperAdmin->workspacePaths())->toBe(['super-admin', 'admin', UserRole::SHARED_WORKSPACE_PATH]);
    });

    // Expected: an empty list.
    it('gives the retired User role nowhere to return to', function () {
        expect(UserRole::User->workspacePaths())->toBe([]);
    });
});

describe('UserRole::isStaff', function () {
    // Expected: true for super admin, admin and employee.
    it('treats administrators and employees as staff', function (UserRole $role) {
        expect($role->isStaff())->toBeTrue();
    })->with([UserRole::SuperAdmin, UserRole::Admin, UserRole::Employee]);

    // Expected: returns false.
    it('does not treat the retired User role as staff', function () {
        expect(UserRole::User->isStaff())->toBeFalse();
    });
});

describe('UserRole::isAdministrative', function () {
    // Expected: true for both administrator roles.
    it('is true for super administrators and administrators', function (UserRole $role) {
        expect($role->isAdministrative())->toBeTrue();
    })->with([UserRole::SuperAdmin, UserRole::Admin]);

    // Expected: false for employee and User.
    it('is false for employees and the retired User role', function (UserRole $role) {
        expect($role->isAdministrative())->toBeFalse();
    })->with([UserRole::Employee, UserRole::User]);
});
