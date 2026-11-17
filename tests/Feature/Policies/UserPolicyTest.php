<?php

use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('who can see an employee', function (Closure $viewer, bool $canSee) {
    $administrator = User::factory()->admin()->create();
    $employee = User::factory()->managedBy($administrator)->create();

    expect($viewer($administrator)->can('viewEmployee', $employee))->toBe($canSee);
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->create(), true],
    'managing administrator' => [fn (User $administrator) => $administrator, true],
    'another administrator' => [fn () => User::factory()->admin()->create(), false],
    'the employee' => [fn () => User::factory()->employee()->create(), false],
]);

test('who can manage employee and administrator accounts', function (Closure $actor, array $abilities) {
    $administrator = User::factory()->admin()->create();
    $employee = User::factory()->managedBy($administrator)->create();
    $user = $actor($administrator);

    expect([
        'create employees' => $user->can('createEmployee', User::class),
        'edit employees' => $user->can('updateEmployee', $employee),
        'delete employees' => $user->can('deleteEmployee', $employee),
        'list administrators' => $user->can('viewAnyAdministrators', User::class),
        'create administrators' => $user->can('createAdministrator', User::class),
        'edit administrators' => $user->can('updateAdministrator', $administrator),
    ])->toBe($abilities);
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->create(), [
        'create employees' => true, 'edit employees' => true, 'delete employees' => true,
        'list administrators' => true, 'create administrators' => true, 'edit administrators' => true,
    ]],
    'managing administrator' => [fn (User $administrator) => $administrator, [
        'create employees' => true, 'edit employees' => true, 'delete employees' => false,
        'list administrators' => false, 'create administrators' => false, 'edit administrators' => false,
    ]],
    'another administrator' => [fn () => User::factory()->admin()->create(), [
        'create employees' => true, 'edit employees' => false, 'delete employees' => false,
        'list administrators' => false, 'create administrators' => false, 'edit administrators' => false,
    ]],
    'employee' => [fn () => User::factory()->employee()->create(), [
        'create employees' => false, 'edit employees' => false, 'delete employees' => false,
        'list administrators' => false, 'create administrators' => false, 'edit administrators' => false,
    ]],
]);

test('nobody can manage a super administrator account from the web', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $otherSuperAdmin = User::factory()->superAdmin()->create();

    expect($superAdmin->can('updateAdministrator', $otherSuperAdmin))->toBeFalse()
        ->and($superAdmin->can('updateEmployee', $otherSuperAdmin))->toBeFalse()
        ->and($superAdmin->can('deleteEmployee', $otherSuperAdmin))->toBeFalse();
});

/*
 * Phase 2 (Group 1) tests: one describe block per application method.
 * Run only these: php artisan test tests/Feature/Policies/UserPolicyTest.php --filter="UserPolicy::"
 */
describe('UserPolicy::viewAnyEmployees', function () {
    // Expected: true for super admin and admin.
    it('lets both administrator roles open the employee list', function (string $role) {
        expect((new UserPolicy)->viewAnyEmployees(User::factory()->{$role}()->make()))->toBeTrue();
    })->with(['superAdmin', 'admin']);

    // Expected: returns false.
    it('keeps employees out of the employee list', function () {
        expect((new UserPolicy)->viewAnyEmployees(User::factory()->employee()->make()))->toBeFalse();
    });
});

describe('UserPolicy::viewEmployee', function () {
    // Expected: allowed for both.
    it('lets the managing administrator and the super administrator view the employee', function () {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($admin)->create();

        expect((new UserPolicy)->viewEmployee($admin, $employee)->allowed())->toBeTrue()
            ->and((new UserPolicy)->viewEmployee(User::factory()->superAdmin()->create(), $employee)->allowed())->toBeTrue();
    });

    // Expected: status 404 in both cases.
    it('answers "not found" for another administrator\'s employee, or for a non-employee account', function () {
        $employee = User::factory()->managedBy(User::factory()->admin()->create())->create();
        $superAdmin = User::factory()->superAdmin()->create();

        expect((new UserPolicy)->viewEmployee(User::factory()->admin()->create(), $employee)->status())->toBe(404)
            ->and((new UserPolicy)->viewEmployee($superAdmin, User::factory()->admin()->create())->status())->toBe(404);
    });
});

describe('UserPolicy::createEmployee', function () {
    // Expected: returns true.
    it('lets both administrator roles add employees', function (string $role) {
        expect((new UserPolicy)->createEmployee(User::factory()->{$role}()->make()))->toBeTrue();
    })->with(['superAdmin', 'admin']);

    // Expected: returns false.
    it('stops employees adding employees', function () {
        expect((new UserPolicy)->createEmployee(User::factory()->employee()->make()))->toBeFalse();
    });
});

describe('UserPolicy::updateEmployee', function () {
    // Expected: the policy allows it.
    it('lets an administrator edit an employee they manage', function () {
        $admin = User::factory()->admin()->create();

        expect((new UserPolicy)->updateEmployee($admin, User::factory()->managedBy($admin)->create())->allowed())->toBeTrue();
    });

    // Expected: denied with status 404.
    it('answers "not found" when an administrator tries to edit an employee they do not manage', function () {
        $response = (new UserPolicy)->updateEmployee(User::factory()->admin()->create(), User::factory()->employee()->create());

        expect($response->denied())->toBeTrue()->and($response->status())->toBe(404);
    });
});

describe('UserPolicy::deleteEmployee', function () {
    // Expected: returns true.
    it('lets the super administrator delete an employee', function () {
        expect((new UserPolicy)->deleteEmployee(User::factory()->superAdmin()->make(), User::factory()->employee()->make()))->toBeTrue();
    });

    // Expected: false in both cases.
    it('stops the managing administrator deleting, and never deletes an administrator this way', function () {
        $admin = User::factory()->admin()->create();

        expect((new UserPolicy)->deleteEmployee($admin, User::factory()->managedBy($admin)->create()))->toBeFalse()
            ->and((new UserPolicy)->deleteEmployee(User::factory()->superAdmin()->make(), User::factory()->admin()->make()))->toBeFalse();
    });
});

describe('UserPolicy::viewAnyAdministrators', function () {
    // Expected: returns true.
    it('lets the super administrator list administrators', function () {
        expect((new UserPolicy)->viewAnyAdministrators(User::factory()->superAdmin()->make()))->toBeTrue();
    });

    // Expected: returns false.
    it('hides the administrator list from administrators and employees', function (string $role) {
        expect((new UserPolicy)->viewAnyAdministrators(User::factory()->{$role}()->make()))->toBeFalse();
    })->with(['admin', 'employee']);
});

describe('UserPolicy::viewAdministrator', function () {
    // Expected: returns true.
    it('lets the super administrator view an administrator account', function () {
        expect((new UserPolicy)->viewAdministrator(User::factory()->superAdmin()->make(), User::factory()->admin()->make()))->toBeTrue();
    });

    // Expected: false in both cases.
    it('is false for a viewer who is not the super administrator, or a target who is not an administrator', function () {
        expect((new UserPolicy)->viewAdministrator(User::factory()->admin()->make(), User::factory()->admin()->make()))->toBeFalse()
            ->and((new UserPolicy)->viewAdministrator(User::factory()->superAdmin()->make(), User::factory()->employee()->make()))->toBeFalse();
    });
});

describe('UserPolicy::createAdministrator', function () {
    // Expected: returns true.
    it('lets the super administrator add administrators', function () {
        expect((new UserPolicy)->createAdministrator(User::factory()->superAdmin()->make()))->toBeTrue();
    });

    // Expected: returns false.
    it('stops administrators and employees creating administrators', function (string $role) {
        expect((new UserPolicy)->createAdministrator(User::factory()->{$role}()->make()))->toBeFalse();
    })->with(['admin', 'employee']);
});

describe('UserPolicy::updateAdministrator', function () {
    // Expected: returns true.
    it('lets the super administrator edit an administrator', function () {
        expect((new UserPolicy)->updateAdministrator(User::factory()->superAdmin()->make(), User::factory()->admin()->make()))->toBeTrue();
    });

    // Expected: false in both cases.
    it('stops an administrator editing themselves or another administrator', function () {
        $admin = User::factory()->admin()->make();

        expect((new UserPolicy)->updateAdministrator($admin, $admin))->toBeFalse()
            ->and((new UserPolicy)->updateAdministrator($admin, User::factory()->admin()->make()))->toBeFalse();
    });
});

describe('UserPolicy::manages (private, via viewEmployee)', function () {
    // Expected: allowed, with zero database queries.
    it('reads the manager from an already-loaded profile without another query', function () {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($admin)->create()->load('employeeProfile');

        DB::enableQueryLog();
        $allowed = (new UserPolicy)->viewEmployee($admin, $employee)->allowed();

        expect($allowed)->toBeTrue()->and(DB::getQueryLog())->toBe([]);
    });

    // Expected: an admin is denied.
    it('treats an employee without a staff profile as unmanaged', function () {
        $employee = User::factory()->employee()->create();

        expect((new UserPolicy)->viewEmployee(User::factory()->admin()->create(), $employee)->allowed())->toBeFalse();
    });
});
