<?php

/*
 * Tests for App\Models\User: relationships to profiles, projects, tasks, comments and
 * audit entries, and the role, activity, statistics and management query scopes
 * (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Models/UserRelationsAndScopesTest.php
 */

use App\Enums\AuditEvent;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\EmployeeProfile;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('User::employeeProfile', function () {
    // Expected: the employee's own staff profile, with its employee code.
    it('returns the employee\'s staff profile', function () {
        $employee = User::factory()->employee()->create();
        $profile = EmployeeProfile::factory()->for($employee)->create(['employee_code' => 'FDR-T0001']);
        EmployeeProfile::factory()->create();

        expect($employee->employeeProfile->is($profile))->toBeTrue()
            ->and($employee->employeeProfile->employee_code)->toBe('FDR-T0001');
    });

    // Expected: null for an administrator, who has no staff profile.
    it('is null for an account without a staff profile', function () {
        EmployeeProfile::factory()->create();

        expect(User::factory()->admin()->create()->employeeProfile)->toBeNull();
    });
});

describe('User::managedProfiles', function () {
    // Expected: the two profiles naming this administrator in managed_by.
    it('lists the profiles of the employees the administrator manages', function () {
        $admin = User::factory()->admin()->create();
        $managed = User::factory()->count(2)->managedBy($admin)->create();
        User::factory()->managedBy(User::factory()->admin()->create())->create();

        expect($admin->managedProfiles()->orderBy('user_id')->pluck('user_id')->all())->toBe($managed->pluck('id')->all());
    });

    // Expected: an empty list for an administrator nobody reports to, even when an
    // unmanaged employee exists.
    it('is empty for an administrator who manages nobody', function () {
        User::factory()->managedBy(null)->create();

        expect(User::factory()->admin()->create()->managedProfiles()->count())->toBe(0);
    });
});

describe('User::managedProjects', function () {
    // Expected: the two projects with this administrator in manager_id.
    it('lists the projects the administrator is responsible for', function () {
        $admin = User::factory()->admin()->create();
        $own = Project::factory()->count(2)->managedBy($admin)->create();
        Project::factory()->managedBy(User::factory()->admin()->create())->create();
        Project::factory()->managedBy(null)->create();

        expect($admin->managedProjects()->orderBy('id')->pluck('id')->all())->toBe($own->pluck('id')->all());
    });

    // Expected: a deleted project is no longer listed (1 of 2 left).
    it('leaves out deleted projects', function () {
        $admin = User::factory()->admin()->create();
        $kept = Project::factory()->managedBy($admin)->create();
        Project::factory()->managedBy($admin)->create()->delete();

        expect($admin->managedProjects()->pluck('id')->all())->toBe([$kept->id]);
    });
});

describe('User::projects', function () {
    // Expected: the project whose team includes the employee, with the administrator who
    // added them in pivot assigned_by.
    it('lists the projects whose team the employee is on, with who added them', function () {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();
        $project = Project::factory()->create();
        $project->members()->attach($employee->id, ['assigned_by' => $admin->id]);
        Project::factory()->create();

        $projects = $employee->projects()->get();

        expect($projects->pluck('id')->all())->toBe([$project->id])
            ->and($projects->first()->pivot->assigned_by)->toBe($admin->id);
    });

    // Expected: a project where the employee only has a task is not listed, because
    // projects() is about team membership.
    it('does not count a project where the employee only has a task', function () {
        $employee = User::factory()->employee()->create();
        Task::factory()->assignedTo($employee)->create(['project_id' => Project::factory()->create()->id]);

        expect($employee->projects()->count())->toBe(0);
    });
});

describe('User::assignedTasks', function () {
    // Expected: the two tasks assigned to the employee, each with the assigning
    // administrator in pivot assigned_by.
    it('lists the tasks assigned to the user, with who assigned them', function () {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();
        $tasks = Task::factory()->count(2)->assignedTo($employee)->create(['created_by' => $admin->id]);
        Task::factory()->assignedTo(User::factory()->employee()->create())->create();

        $assigned = $employee->assignedTasks()->orderBy('tasks.id')->get();

        expect($assigned->pluck('id')->all())->toBe($tasks->pluck('id')->all())
            ->and($assigned->pluck('pivot.assigned_by')->unique()->all())->toBe([$admin->id]);
    });

    // Expected: the administrator who created a task does not have it among their
    // assigned tasks; a deleted task is left out of the employee's list.
    it('leaves out tasks the user only created, and deleted tasks', function () {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();
        $kept = Task::factory()->assignedTo($employee)->create(['created_by' => $admin->id]);
        Task::factory()->assignedTo($employee)->create(['created_by' => $admin->id])->delete();

        expect($admin->assignedTasks()->count())->toBe(0)
            ->and($employee->assignedTasks()->pluck('tasks.id')->all())->toBe([$kept->id]);
    });
});

describe('User::createdTasks', function () {
    // Expected: the two tasks with this administrator in created_by.
    it('lists the tasks the administrator created', function () {
        $admin = User::factory()->admin()->create();
        $created = Task::factory()->count(2)->create(['created_by' => $admin->id]);
        Task::factory()->create();

        expect($admin->createdTasks()->orderBy('id')->pluck('id')->all())->toBe($created->pluck('id')->all());
    });

    // Expected: the employee a task is assigned to has no created tasks.
    it('does not include tasks the user was only assigned', function () {
        $employee = User::factory()->employee()->create();
        Task::factory()->assignedTo($employee)->create();

        expect($employee->createdTasks()->count())->toBe(0);
    });
});

describe('User::taskSubmissions', function () {
    // Expected: the two work updates the employee posted, not a colleague's.
    it('lists the work updates the employee posted', function () {
        $employee = User::factory()->employee()->create();
        $own = TaskSubmission::factory()->count(2)->create(['user_id' => $employee->id]);
        TaskSubmission::factory()->create();

        expect($employee->taskSubmissions()->orderBy('id')->pluck('id')->all())->toBe($own->pluck('id')->all());
    });

    // Expected: an employee who never posted gets an empty list.
    it('is empty for a user who never posted a work update', function () {
        TaskSubmission::factory()->create();

        expect(User::factory()->employee()->create()->taskSubmissions()->count())->toBe(0);
    });
});

describe('User::taskComments', function () {
    // Expected: the two comments the user wrote, not a colleague's.
    it('lists the comments the user wrote', function () {
        $employee = User::factory()->employee()->create();
        $own = TaskComment::factory()->count(2)->create(['user_id' => $employee->id]);
        TaskComment::factory()->create();

        expect($employee->taskComments()->orderBy('id')->pluck('id')->all())->toBe($own->pluck('id')->all());
    });

    // Expected: a deleted comment is no longer listed (1 of 2 left).
    it('leaves out deleted comments', function () {
        $employee = User::factory()->employee()->create();
        $kept = TaskComment::factory()->create(['user_id' => $employee->id]);
        TaskComment::factory()->create(['user_id' => $employee->id])->delete();

        expect($employee->taskComments()->pluck('id')->all())->toBe([$kept->id]);
    });
});

describe('User::activityLogs', function () {
    // Expected: the two audit entries recorded for this user, not another user's entry.
    it('lists the audit entries recorded for the user', function () {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();
        $login = ActivityLog::create(['user_id' => $admin->id, 'event' => AuditEvent::Login, 'description' => 'Signed in']);
        $logout = ActivityLog::create(['user_id' => $admin->id, 'event' => AuditEvent::Logout, 'description' => 'Signed out']);
        ActivityLog::create(['user_id' => $other->id, 'event' => AuditEvent::Login, 'description' => 'Signed in']);

        expect($admin->activityLogs()->orderBy('id')->pluck('id')->all())->toBe([$login->id, $logout->id]);
    });

    // Expected: entries without a user (e.g. a failed sign-in for an unknown address) belong
    // to nobody, so the user's list stays empty.
    it('does not include entries recorded without a user', function () {
        $admin = User::factory()->admin()->create();
        ActivityLog::create(['user_id' => null, 'event' => AuditEvent::LoginFailed, 'description' => 'Failed sign-in']);

        expect($admin->activityLogs()->count())->toBe(0);
    });
});

describe('User::superAdmins (query scope)', function () {
    // Expected: only the super administrator account out of one of each role.
    it('selects only super administrators', function () {
        $super = User::factory()->superAdmin()->create();
        User::factory()->admin()->create();
        User::factory()->employee()->create();

        expect(User::query()->superAdmins()->pluck('id')->all())->toBe([$super->id]);
    });

    // Expected: a deactivated super administrator is still selected (the scope filters by
    // role only).
    it('includes deactivated super administrators', function () {
        $inactive = User::factory()->superAdmin()->inactive()->create();

        expect(User::query()->superAdmins()->pluck('id')->all())->toBe([$inactive->id]);
    });
});

describe('User::admins (query scope)', function () {
    // Expected: only the administrator, not the super administrator or the employee.
    it('selects only administrators, not super administrators', function () {
        User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();
        User::factory()->employee()->create();

        expect(User::query()->admins()->pluck('id')->all())->toBe([$admin->id]);
    });

    // Expected: an active and a deactivated administrator are both selected; a deleted one
    // is not.
    it('includes deactivated administrators but not deleted ones', function () {
        $active = User::factory()->admin()->create();
        $inactive = User::factory()->admin()->inactive()->create();
        User::factory()->admin()->create()->delete();

        expect(User::query()->admins()->orderBy('id')->pluck('id')->all())->toBe([$active->id, $inactive->id]);
    });
});

describe('User::employees (query scope)', function () {
    // Expected: the two employees, not the administrators.
    it('selects only employees', function () {
        User::factory()->superAdmin()->create();
        User::factory()->admin()->create();
        $employees = User::factory()->employee()->count(2)->create();

        expect(User::query()->employees()->orderBy('id')->pluck('id')->all())->toBe($employees->pluck('id')->all());
    });

    // Expected: a deactivated employee is still an employee; a deleted one is left out.
    it('includes deactivated employees but not deleted ones', function () {
        $inactive = User::factory()->employee()->inactive()->create();
        User::factory()->employee()->create()->delete();

        expect(User::query()->employees()->pluck('id')->all())->toBe([$inactive->id]);
    });
});

describe('User::active (query scope)', function () {
    // Expected: only the account that has not been deactivated.
    it('selects only accounts that are not deactivated', function () {
        $active = User::factory()->employee()->create();
        User::factory()->employee()->inactive()->create();

        expect(User::query()->active()->pluck('id')->all())->toBe([$active->id]);
    });

    // Expected: combined with employees(), active administrators are left out, giving 1
    // active employee.
    it('combines with the role scopes', function () {
        $employee = User::factory()->employee()->create();
        User::factory()->employee()->inactive()->create();
        User::factory()->admin()->create();

        expect(User::query()->employees()->active()->pluck('id')->all())->toBe([$employee->id]);
    });
});

describe('User::withTaskStatistics (query scope)', function () {
    // Expected: assigned 5, done 2, open 3, overdue 1, on time 1 (one done task finished
    // before its deadline, one after it).
    it('adds the assigned, done, open, overdue and on-time task counts', function () {
        $employee = User::factory()->employee()->create();
        Task::factory()->assignedTo($employee)->create();
        Task::factory()->status(TaskStatus::RevisionRequired)->assignedTo($employee)->create();
        Task::factory()->overdue()->assignedTo($employee)->create();
        Task::factory()->status(TaskStatus::Completed)->assignedTo($employee)->create(['deadline' => now()->addDay()]);
        Task::factory()->status(TaskStatus::Approved)->assignedTo($employee)->create(['deadline' => now()->subDays(2)]);

        $loaded = User::query()->whereKey($employee->id)->withTaskStatistics()->sole();

        expect([
            $loaded->assigned_tasks_count,
            $loaded->done_tasks_count,
            $loaded->open_tasks_count,
            $loaded->overdue_tasks_count,
            $loaded->on_time_tasks_count,
        ])->toBe([5, 2, 3, 1, 1]);
    });

    // Expected: each employee is counted separately (1 assigned for one, 0 for the other),
    // and a late finished task is not counted as overdue.
    it('counts each user\'s own tasks and treats finished late work as not overdue', function () {
        $busy = User::factory()->employee()->create();
        $idle = User::factory()->employee()->create();
        Task::factory()->status(TaskStatus::Completed)->assignedTo($busy)->create(['deadline' => now()->subWeek()]);

        $counts = User::query()->employees()->withTaskStatistics()->get()->keyBy('id');

        expect([$counts[$busy->id]->assigned_tasks_count, $counts[$busy->id]->overdue_tasks_count, $counts[$busy->id]->on_time_tasks_count])->toBe([1, 0, 0])
            ->and([$counts[$idle->id]->assigned_tasks_count, $counts[$idle->id]->done_tasks_count])->toBe([0, 0]);
    });
});

describe('User::managedBy (query scope)', function () {
    // Expected: only the two employees whose profile names this administrator.
    it('selects the employees whose profile names the administrator', function () {
        $admin = User::factory()->admin()->create();
        $managed = User::factory()->count(2)->managedBy($admin)->create();
        User::factory()->managedBy(User::factory()->admin()->create())->create();

        expect(User::query()->managedBy($admin)->orderBy('id')->pluck('id')->all())->toBe($managed->pluck('id')->all());
    });

    // Expected: an employee with no manager and an employee with no profile at all are left
    // out (count 0).
    it('leaves out employees without a manager or without a profile', function () {
        $admin = User::factory()->admin()->create();
        User::factory()->managedBy(null)->create();
        User::factory()->employee()->create();

        expect(User::query()->managedBy($admin)->count())->toBe(0);
    });
});

describe('User::manageableBy (query scope)', function () {
    // Expected: a super administrator may manage all three employees, managed or not, but
    // no administrator accounts.
    it('lets a super administrator manage every employee', function () {
        $admin = User::factory()->admin()->create();
        $employees = collect([
            User::factory()->managedBy($admin)->create(),
            User::factory()->managedBy(null)->create(),
            User::factory()->employee()->create(),
        ]);

        expect(User::query()->manageableBy(User::factory()->superAdmin()->create())->orderBy('id')->pluck('id')->all())
            ->toBe($employees->pluck('id')->all());
    });

    // Expected: an administrator may manage only their own employee; an employee may manage
    // nobody.
    it('limits an administrator to their own employees and gives employees none', function () {
        $admin = User::factory()->admin()->create();
        $own = User::factory()->managedBy($admin)->create();
        User::factory()->managedBy(User::factory()->admin()->create())->create();

        expect(User::query()->manageableBy($admin)->pluck('id')->all())->toBe([$own->id])
            ->and(User::query()->manageableBy($own)->count())->toBe(0);
    });
});
