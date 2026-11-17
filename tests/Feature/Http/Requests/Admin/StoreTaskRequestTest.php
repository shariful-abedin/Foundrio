<?php

/*
 * Tests for App\Http\Requests\Admin\StoreTaskRequest: the form for assigning a
 * new task to one or more employees.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Admin/StoreTaskRequestTest.php
 */

use App\Http\Requests\Admin\StoreTaskRequest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

/**
 * A valid "new task" form assigned to the given employees.
 *
 * @param  list<int>  $assigneeIds
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function newTaskForm(array $assigneeIds, array $overrides = []): array
{
    return [
        'title' => 'Prepare load calculations',
        'description' => 'Calculate dead and live loads for floors 1 to 6.',
        'assignee_ids' => $assigneeIds,
        'priority' => 'high',
        'deadline' => now()->addWeek()->toDateString(),
        ...$overrides,
    ];
}

describe('StoreTaskRequest::authorize', function () {
    // Expected: both administrator roles may assign tasks.
    it('lets administrators assign tasks', function (string $role) {
        $user = User::factory()->{$role}()->create();

        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([User::factory()->managedBy($user)->create()->id]), $user);

        expect($result->authorized)->toBeTrue();
    })->with(['superAdmin', 'admin']);

    // Expected: an employee is refused with 403.
    it('refuses employees', function () {
        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([1]), User::factory()->employee()->create());

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(403);
    });
});

describe('StoreTaskRequest::rules', function () {
    // Expected: a complete form for the administrator's own employee passes.
    it('accepts a complete form', function () {
        $administrator = User::factory()->admin()->create();

        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([User::factory()->managedBy($administrator)->create()->id]), $administrator);

        expect($result->passed())->toBeTrue();
    });

    // Expected: title, description and priority are required, and the priority must be a known one.
    it('requires a title, a description and a known priority', function () {
        $administrator = User::factory()->admin()->create();

        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([User::factory()->managedBy($administrator)->create()->id], ['title' => '', 'description' => '', 'priority' => 'whenever']), $administrator);

        expect($result->errors)->toHaveKeys(['title', 'description', 'priority']);
    });
});

describe('StoreTaskRequest::assigneeRules (protected, via rules)', function () {
    // Expected: no assignee gets "Choose at least one employee to assign the task to."
    it('requires at least one assignee', function () {
        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([]), User::factory()->admin()->create());

        expect($result->error('assignee_ids'))->toBe('Choose at least one employee to assign the task to.');
    });

    // Expected: the same employee twice gets "Each employee can be assigned only once.", and 21 assignees "at most 20 employees".
    it('refuses duplicates and more than twenty assignees', function () {
        $administrator = User::factory()->admin()->create();
        $employees = User::factory()->count(21)->managedBy($administrator)->create()->pluck('id')->all();
        $employee = $employees[0];

        $duplicate = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([$employee, $employee]), $administrator);
        $tooMany = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm($employees), $administrator);

        expect($duplicate->error('assignee_ids.0'))->toBe('Each employee can be assigned only once.')
            ->and($tooMany->error('assignee_ids'))->toBe('A task can be assigned to at most 20 employees.');
    });
});

describe('StoreTaskRequest::deadlineRules (protected, via rules)', function () {
    // Expected: a deadline of today passes, but yesterday gets "The deadline cannot be in the past or before the start date."
    it('accepts today but not a day in the past', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create()->id;

        $today = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([$employee], ['deadline' => now()->toDateString()]), $administrator);
        $yesterday = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([$employee], ['deadline' => now()->subDay()->toDateString()]), $administrator);

        expect($today->passed())->toBeTrue()
            ->and($yesterday->error('deadline'))->toBe('The deadline cannot be in the past or before the start date.');
    });

    // Expected: a deadline before the chosen start date is refused.
    it('refuses a deadline before the start date', function () {
        $administrator = User::factory()->admin()->create();

        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([User::factory()->managedBy($administrator)->create()->id], [
            'start_date' => now()->addDays(10)->toDateString(),
            'deadline' => now()->addDays(5)->toDateString(),
        ]), $administrator);

        expect($result->errors)->toHaveKey('deadline');
    });
});

describe('StoreTaskRequest::messages', function () {
    // Expected: a project the administrator cannot see gets "Choose one of your projects."
    it('asks for one of the administrator\'s own projects', function () {
        $administrator = User::factory()->admin()->create();
        $othersProject = Project::factory()->managedBy(User::factory()->admin()->create())->create();

        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([User::factory()->managedBy($administrator)->create()->id], ['project_id' => $othersProject->id]), $administrator);

        expect($result->error('project_id'))->toBe('Choose one of your projects.');
    });

    // Expected: every custom message belongs to a field that has a rule.
    it('only has messages for fields that are validated', function () {
        $administrator = User::factory()->admin()->create();
        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([User::factory()->managedBy($administrator)->create()->id]), $administrator);

        foreach (array_keys($result->request->messages()) as $key) {
            expect($result->request->rules())->toHaveKey(preg_replace('/\.(\w+)$/', '', $key));
        }
    });
});

describe('StoreTaskRequest::taskDetails', function () {
    // Expected: title, description, priority, start date and the deadline (as a date object).
    it('returns the task fields ready to save', function () {
        $administrator = User::factory()->admin()->create();

        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([User::factory()->managedBy($administrator)->create()->id], ['start_date' => now()->toDateString()]), $administrator);
        $details = $result->request->taskDetails();

        expect(array_keys($details))->toBe(['title', 'description', 'priority', 'start_date', 'deadline'])
            ->and($details['title'])->toBe('Prepare load calculations')
            ->and($details['deadline'])->toBeInstanceOf(Carbon::class);
    });

    // Expected: an extra "status" field sent with the form is not part of the details, so a new task cannot start as approved.
    it('ignores a status sent with the form', function () {
        $administrator = User::factory()->admin()->create();

        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([User::factory()->managedBy($administrator)->create()->id], ['status' => 'approved']), $administrator);

        expect($result->request->taskDetails())->not->toHaveKey('status');
    });
});

describe('StoreTaskRequest::deadline', function () {
    // Expected: the chosen day at 23:59:59, so the whole day counts.
    it('moves the deadline to the end of the chosen day', function () {
        $administrator = User::factory()->admin()->create();

        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([User::factory()->managedBy($administrator)->create()->id], ['deadline' => '2030-03-15']), $administrator);

        expect($result->request->deadline()->format('Y-m-d H:i:s'))->toBe('2030-03-15 23:59:59');
    });

    // Expected: the deadline is not overdue until the chosen day has ended.
    it('is still in the future late on the chosen day', function () {
        $this->travelTo(Carbon::parse('2030-03-15 22:00:00'));
        $administrator = User::factory()->admin()->create();

        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([User::factory()->managedBy($administrator)->create()->id], ['deadline' => '2030-03-15']), $administrator);

        expect($result->request->deadline()->isFuture())->toBeTrue();
    });
});

describe('StoreTaskRequest::assignees', function () {
    // Expected: the chosen employees, sorted by name.
    it('returns the chosen employees in alphabetical order', function () {
        $administrator = User::factory()->admin()->create();
        $zara = User::factory()->managedBy($administrator)->create(['name' => 'Zara Khan']);
        $arif = User::factory()->managedBy($administrator)->create(['name' => 'Arif Hossain']);

        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([$zara->id, $arif->id]), $administrator);

        expect($result->request->assignees()->pluck('name')->all())->toBe(['Arif Hossain', 'Zara Khan']);
    });

    // Expected: exactly the employees chosen, nobody else.
    it('returns only the employees that were chosen', function () {
        $administrator = User::factory()->admin()->create();
        $chosen = User::factory()->managedBy($administrator)->create();
        User::factory()->managedBy($administrator)->create();

        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([$chosen->id]), $administrator);

        expect($result->request->assignees()->pluck('id')->all())->toBe([$chosen->id]);
    });
});

describe('StoreTaskRequest::project', function () {
    // Expected: the chosen project.
    it('returns the chosen project', function () {
        $administrator = User::factory()->admin()->create();
        $project = Project::factory()->managedBy($administrator)->create();

        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([User::factory()->managedBy($administrator)->create()->id], ['project_id' => $project->id]), $administrator);

        expect($result->request->project()?->is($project))->toBeTrue();
    });

    // Expected: null when the task is not linked to a project.
    it('returns null when no project was chosen', function () {
        $administrator = User::factory()->admin()->create();

        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([User::factory()->managedBy($administrator)->create()->id]), $administrator);

        expect($result->request->project())->toBeNull();
    });
});

describe('StoreTaskRequest::visibleProjectIds (protected, via rules)', function () {
    // Expected: an administrator may link the task to a project they manage.
    it('lets an administrator choose a project they manage', function () {
        $administrator = User::factory()->admin()->create();

        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([User::factory()->managedBy($administrator)->create()->id], ['project_id' => Project::factory()->managedBy($administrator)->create()->id]), $administrator);

        expect($result->passed())->toBeTrue();
    });

    // Expected: the super administrator may choose any project, including one managed by someone else.
    it('lets the super administrator choose any project', function () {
        $superAdmin = User::factory()->superAdmin()->create();

        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([User::factory()->employee()->create()->id], ['project_id' => Project::factory()->managedBy(User::factory()->admin()->create())->create()->id]), $superAdmin);

        expect($result->passed())->toBeTrue();
    });
});

describe('StoreTaskRequest::assignableEmployeeIds (protected, via rules)', function () {
    // Expected: another administrator's employee gets "Choose only your own active employees."
    it('refuses another administrator\'s employee', function () {
        $administrator = User::factory()->admin()->create();
        $othersEmployee = User::factory()->managedBy(User::factory()->admin()->create())->create();

        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([$othersEmployee->id]), $administrator);

        expect($result->error('assignee_ids.0'))->toBe('Choose only your own active employees.');
    });

    // Expected: a deactivated employee, even the administrator's own, cannot be assigned.
    it('refuses a deactivated employee', function () {
        $administrator = User::factory()->admin()->create();
        $deactivated = User::factory()->managedBy($administrator)->inactive()->create();

        $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([$deactivated->id]), $administrator);

        expect($result->error('assignee_ids.0'))->toBe('Choose only your own active employees.');
    });
});
