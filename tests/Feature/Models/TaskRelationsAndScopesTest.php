<?php

/*
 * Tests for App\Models\Task: the task's related records (creator, approver, project,
 * assignees, work updates, files, comments, audit entries), who it is assigned to or
 * managed by, and the query scopes that decide which tasks each user sees
 * (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Models/TaskRelationsAndScopesTest.php
 */

use App\Enums\AuditEvent;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

describe('Task::creator', function () {
    // Expected: the creator is the administrator stored in created_by.
    it('is the administrator who assigned the task', function () {
        $administrator = User::factory()->admin()->create();
        $task = Task::factory()->create(['created_by' => $administrator->id]);

        expect($task->fresh()->creator->id)->toBe($administrator->id);
    });

    // Expected: the creator is still returned after their account is soft-deleted.
    it('still names the creator after their account has been deleted', function () {
        $administrator = User::factory()->admin()->create();
        $task = Task::factory()->create(['created_by' => $administrator->id]);

        $administrator->delete();

        expect($task->fresh()->creator)->not->toBeNull()
            ->and($task->fresh()->creator->id)->toBe($administrator->id);
    });
});

describe('Task::approver', function () {
    // Expected: the approver is the administrator stored in approved_by, even after their
    // account is soft-deleted.
    it('is the administrator who approved the task, even after their account is deleted', function () {
        $approver = User::factory()->admin()->create();
        $task = Task::factory()->status(TaskStatus::Approved)->create(['approved_by' => $approver->id]);

        $approver->delete();

        expect($task->fresh()->approver->id)->toBe($approver->id);
    });

    // Expected: a task nobody has approved has no approver (null).
    it('is empty for a task nobody has approved', function () {
        $task = Task::factory()->create();

        expect($task->fresh()->approver)->toBeNull();
    });
});

describe('Task::project', function () {
    // Expected: the task's project is the one stored in project_id.
    it('is the project the task belongs to', function () {
        $project = Project::factory()->create();
        $task = Task::factory()->create(['project_id' => $project->id]);

        expect($task->fresh()->project->id)->toBe($project->id);
    });

    // Expected: a soft-deleted project is still returned, so old tasks keep their context.
    it('still returns the project after it has been deleted', function () {
        $project = Project::factory()->create();
        $task = Task::factory()->create(['project_id' => $project->id]);

        $project->delete();

        expect($task->fresh()->project)->not->toBeNull()
            ->and($task->fresh()->project->trashed())->toBeTrue();
    });

    // Expected: a task outside any project has no project (null).
    it('is empty for a task that is not part of a project', function () {
        expect(Task::factory()->create()->fresh()->project)->toBeNull();
    });
});

describe('Task::assignees', function () {
    // Expected: only the two employees attached to this task are listed, not the employee
    // assigned to another task.
    it('lists only the employees assigned to this task', function () {
        [$first, $second, $other] = User::factory()->employee()->count(3)->create();
        $task = Task::factory()->assignedTo($first)->assignedTo($second)->create();
        Task::factory()->assignedTo($other)->create();

        expect($task->assignees()->pluck('users.id')->all())->toEqualCanonicalizing([$first->id, $second->id]);
    });

    // Expected: the pivot row keeps who assigned the employee (assigned_by) and when
    // (timestamps are filled).
    it('records who assigned each employee and when', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();
        $task = Task::factory()->create(['created_by' => $administrator->id]);

        $task->assignees()->attach($employee->id, ['assigned_by' => $administrator->id]);
        $assignee = $task->assignees()->sole();

        expect($assignee->pivot->assigned_by)->toBe($administrator->id)
            ->and($assignee->pivot->created_at)->not->toBeNull();
    });
});

describe('Task::submissions', function () {
    // Expected: the two work updates posted on this task are listed, the update on another
    // task is not.
    it('lists every work update posted on the task', function () {
        $task = Task::factory()->create();
        $updates = TaskSubmission::factory()->count(2)->for($task)->create();
        TaskSubmission::factory()->create();

        expect($task->submissions()->pluck('id')->all())->toEqualCanonicalizing($updates->pluck('id')->all());
    });

    // Expected: a task without work updates has an empty list.
    it('is empty before anyone posts an update', function () {
        expect(Task::factory()->create()->submissions()->count())->toBe(0);
    });
});

describe('Task::latestSubmission', function () {
    // Expected: of three updates on the task, the one posted last is returned.
    it('is the most recently posted work update', function () {
        $task = Task::factory()->create();
        TaskSubmission::factory()->count(2)->for($task)->create();
        $latest = TaskSubmission::factory()->for($task)->create();

        expect($task->fresh()->latestSubmission->id)->toBe($latest->id);
    });

    // Expected: when loaded for several tasks at once, each task gets its own newest
    // update, and a task with no updates gets null.
    it('gives each task its own newest update when loaded for several tasks', function () {
        [$first, $second, $empty] = Task::factory()->count(3)->create();
        TaskSubmission::factory()->for($first)->create();
        $firstLatest = TaskSubmission::factory()->for($first)->create();
        // The second task's updates are newer than every update on the first task, but
        // must not be picked for it.
        TaskSubmission::factory()->for($second)->create();
        $secondLatest = TaskSubmission::factory()->for($second)->create();

        $tasks = Task::query()->with('latestSubmission')->orderBy('id')->get()->keyBy('id');

        expect($tasks[$first->id]->latestSubmission->id)->toBe($firstLatest->id)
            ->and($tasks[$second->id]->latestSubmission->id)->toBe($secondLatest->id)
            ->and($tasks[$empty->id]->latestSubmission)->toBeNull();
    });
});

describe('Task::attachments', function () {
    // Expected: both the brief file and the proof-of-work file of this task are listed,
    // and no file from another task.
    it('lists the brief files and the proof-of-work files of the task', function () {
        $task = Task::factory()->create();
        $update = TaskSubmission::factory()->for($task)->create();
        $brief = taskRelationsAttachment($task);
        $proof = taskRelationsAttachment($task, $update);
        taskRelationsAttachment(Task::factory()->create());

        expect($task->attachments()->pluck('id')->all())->toEqualCanonicalizing([$brief->id, $proof->id]);
    });

    // Expected: a task without files has an empty list.
    it('is empty for a task without files', function () {
        taskRelationsAttachment(Task::factory()->create());

        expect(Task::factory()->create()->attachments()->count())->toBe(0);
    });
});

describe('Task::briefAttachments', function () {
    // Expected: only the file attached without a work update (the brief file) is listed.
    it('lists only the reference files supplied with the brief', function () {
        $task = Task::factory()->create();
        $brief = taskRelationsAttachment($task);
        taskRelationsAttachment($task, TaskSubmission::factory()->for($task)->create());

        expect($task->briefAttachments()->pluck('id')->all())->toBe([$brief->id]);
    });

    // Expected: a task whose only files are proof of work has no brief files.
    it('is empty when every file was uploaded as proof of work', function () {
        $task = Task::factory()->create();
        $update = TaskSubmission::factory()->for($task)->create();
        taskRelationsAttachment($task, $update);
        taskRelationsAttachment($task, $update);

        expect($task->briefAttachments()->count())->toBe(0)
            ->and($task->attachments()->count())->toBe(2);
    });
});

describe('Task::comments', function () {
    // Expected: the two comments on this task are listed, the comment on another task is
    // not.
    it('lists the comments on the task', function () {
        $task = Task::factory()->create();
        $comments = TaskComment::factory()->count(2)->for($task)->create();
        TaskComment::factory()->create();

        expect($task->comments()->pluck('id')->all())->toEqualCanonicalizing($comments->pluck('id')->all());
    });

    // Expected: a deleted (soft-deleted) comment is no longer listed.
    it('leaves out comments that have been deleted', function () {
        $task = Task::factory()->create();
        $kept = TaskComment::factory()->for($task)->create();
        TaskComment::factory()->for($task)->create()->delete();

        expect($task->comments()->pluck('id')->all())->toBe([$kept->id]);
    });
});

describe('Task::activities', function () {
    // Expected: the audit entry recorded about this task is listed, with subject type
    // "task" (the morph-map alias, not the class name).
    it('lists the audit entries recorded about the task', function () {
        $task = Task::factory()->create();
        $entry = $task->activities()->create(['event' => AuditEvent::TaskCreated, 'description' => 'Created the task']);

        expect($task->activities()->pluck('id')->all())->toBe([$entry->id])
            ->and($entry->fresh()->subject_type)->toBe('task');
    });

    // Expected: an entry about a project with the same id as the task is not listed.
    it('does not list entries about another kind of record with the same id', function () {
        $task = Task::factory()->create();
        ActivityLog::create([
            'event' => AuditEvent::TaskUpdated,
            'description' => 'Changed a project',
            'subject_type' => 'project',
            'subject_id' => $task->id,
        ]);

        expect($task->activities()->count())->toBe(0);
    });
});

describe('Task::isAssignedTo', function () {
    // Expected: true for the assigned employee, false for another employee.
    it('is true only for an employee assigned to the task', function () {
        [$assigned, $other] = User::factory()->employee()->count(2)->create();
        $task = Task::factory()->assignedTo($assigned)->create();

        expect($task->isAssignedTo($assigned))->toBeTrue()
            ->and($task->isAssignedTo($other))->toBeFalse();
    });

    // Expected: with the assignees already loaded, the answer comes from them and no
    // database query is run.
    it('answers from the already-loaded assignees without another query', function () {
        $employee = User::factory()->employee()->create();
        $task = Task::factory()->assignedTo($employee)->create()->load('assignees');

        $queries = 0;
        DB::listen(function () use (&$queries) {
            $queries++;
        });

        expect($task->isAssignedTo($employee))->toBeTrue()
            ->and($queries)->toBe(0);
    });
});

describe('Task::isManagedBy', function () {
    // Expected: true for the administrator who created (assigned) the task.
    it('is true for the administrator who assigned the task', function () {
        $administrator = User::factory()->admin()->create();
        $task = Task::factory()->create(['created_by' => $administrator->id]);

        expect($task->isManagedBy($administrator))->toBeTrue();
    });

    // Expected: true for the manager of the task's project and for the manager of an
    // assigned employee, even though neither created the task.
    it('is true for the project manager and for the manager of an assigned employee', function () {
        $projectManager = User::factory()->admin()->create();
        $employeeManager = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($employeeManager)->create();
        $project = Project::factory()->managedBy($projectManager)->create();
        $inProject = Task::factory()->create(['project_id' => $project->id]);
        $forEmployee = Task::factory()->assignedTo($employee)->create();

        expect($inProject->isManagedBy($projectManager))->toBeTrue()
            ->and($forEmployee->isManagedBy($employeeManager))->toBeTrue();
    });

    // Expected: false for an administrator with no link to the task.
    it('is false for an unrelated administrator', function () {
        $task = Task::factory()->assignedTo(User::factory()->employee()->create())->create();

        expect($task->isManagedBy(User::factory()->admin()->create()))->toBeFalse();
    });
});

describe('Task::assignedTo (query scope)', function () {
    // Expected: only the two tasks assigned to the employee are returned, including one
    // shared with a colleague.
    it('returns only the tasks assigned to the user', function () {
        [$employee, $colleague] = User::factory()->employee()->count(2)->create();
        $own = Task::factory()->assignedTo($employee)->create();
        $shared = Task::factory()->assignedTo($employee)->assignedTo($colleague)->create();
        Task::factory()->assignedTo($colleague)->create();

        expect(Task::query()->assignedTo($employee)->pluck('id')->all())->toEqualCanonicalizing([$own->id, $shared->id]);
    });

    // Expected: an administrator who created tasks but is assigned to none gets no tasks.
    it('does not count tasks the user created but is not assigned to', function () {
        $administrator = User::factory()->admin()->create();
        Task::factory()->count(2)->create(['created_by' => $administrator->id]);

        expect(Task::query()->assignedTo($administrator)->count())->toBe(0);
    });
});

describe('Task::managedBy (query scope)', function () {
    // Expected: the tasks the administrator created, the task in their project and the
    // task of their employee are returned; another administrator's task is not.
    it('returns tasks the administrator created, tasks in their projects and tasks of their employees', function () {
        $administrator = User::factory()->admin()->create();
        $created = Task::factory()->create(['created_by' => $administrator->id]);
        $inProject = Task::factory()->create(['project_id' => Project::factory()->managedBy($administrator)->create()->id]);
        $ofEmployee = Task::factory()->assignedTo(User::factory()->managedBy($administrator)->create())->create();
        Task::factory()->assignedTo(User::factory()->managedBy(User::factory()->admin()->create())->create())->create();

        expect(Task::query()->managedBy($administrator)->pluck('id')->all())
            ->toEqualCanonicalizing([$created->id, $inProject->id, $ofEmployee->id]);
    });

    // Expected: a task linked to the administrator in all three ways is returned once.
    it('lists a task once even when the administrator is responsible for it in several ways', function () {
        $administrator = User::factory()->admin()->create();
        $task = Task::factory()
            ->assignedTo(User::factory()->managedBy($administrator)->create())
            ->create([
                'created_by' => $administrator->id,
                'project_id' => Project::factory()->managedBy($administrator)->create()->id,
            ]);

        expect(Task::query()->managedBy($administrator)->pluck('id')->all())->toBe([$task->id]);
    });
});

describe('Task::visibleTo (query scope)', function () {
    // Expected: a super administrator sees all three tasks.
    it('shows a super administrator every task', function () {
        Task::factory()->count(3)->create();

        expect(Task::query()->visibleTo(User::factory()->superAdmin()->create())->count())->toBe(3);
    });

    // Expected: an administrator sees only the task they manage, not another
    // administrator's task.
    it('shows an administrator only the tasks they manage', function () {
        $administrator = User::factory()->admin()->create();
        $managed = Task::factory()->create(['created_by' => $administrator->id]);
        Task::factory()->create();

        expect(Task::query()->visibleTo($administrator)->pluck('id')->all())->toBe([$managed->id]);
    });

    // Expected: an employee sees only the task assigned to them.
    it('shows an employee only their own assignments', function () {
        $employee = User::factory()->employee()->create();
        $own = Task::factory()->assignedTo($employee)->create();
        Task::factory()->assignedTo(User::factory()->employee()->create())->create();

        expect(Task::query()->visibleTo($employee)->pluck('id')->all())->toBe([$own->id]);
    });

    // Expected: an account with the retired User role sees no tasks at all.
    it('shows an account with the retired User role nothing', function () {
        Task::factory()->count(2)->create();

        expect(Task::query()->visibleTo(User::factory()->create())->count())->toBe(0);
    });
});

describe('Task::open (query scope)', function () {
    // Expected: Pending, In Progress and Revision Required tasks are returned; Completed and
    // Approved tasks are not.
    it('returns tasks whose work is still outstanding', function () {
        $open = collect([TaskStatus::Pending, TaskStatus::InProgress, TaskStatus::RevisionRequired])
            ->map(fn (TaskStatus $status) => Task::factory()->status($status)->create()->id);
        Task::factory()->status(TaskStatus::Completed)->create();
        Task::factory()->status(TaskStatus::Approved)->create();

        expect(Task::query()->open()->pluck('id')->all())->toEqualCanonicalizing($open->all());
    });

    // Expected: no tasks are returned when every task is finished.
    it('returns nothing when all work is finished', function () {
        Task::factory()->status(TaskStatus::Completed)->create();
        Task::factory()->status(TaskStatus::Approved)->create();

        expect(Task::query()->open()->count())->toBe(0);
    });
});

describe('Task::done (query scope)', function () {
    // Expected: only the Completed and Approved tasks are returned.
    it('returns completed and approved tasks', function () {
        $completed = Task::factory()->status(TaskStatus::Completed)->create();
        $approved = Task::factory()->status(TaskStatus::Approved)->create();
        Task::factory()->status(TaskStatus::InProgress)->create();
        Task::factory()->status(TaskStatus::RevisionRequired)->create();

        expect(Task::query()->done()->pluck('id')->all())->toEqualCanonicalizing([$completed->id, $approved->id]);
    });

    // Expected: no tasks are returned while all work is still open.
    it('returns nothing while all work is still open', function () {
        Task::factory()->status(TaskStatus::Pending)->create();
        Task::factory()->status(TaskStatus::InProgress)->create();

        expect(Task::query()->done()->count())->toBe(0);
    });
});

describe('Task::overdue (query scope)', function () {
    // Expected: the open task past its deadline is returned; the open task still before its
    // deadline and the completed task past its deadline are not.
    it('returns open tasks past their deadline only', function () {
        $late = Task::factory()->overdue()->create();
        Task::factory()->create(['deadline' => now()->addDay()]);
        Task::factory()->status(TaskStatus::Completed)->create(['deadline' => now()->subDay()]);

        expect(Task::query()->overdue()->pluck('id')->all())->toBe([$late->id]);
    });

    // Expected: a deadline one second ago is overdue; a deadline at this exact second is
    // not yet overdue.
    it('treats a task as overdue only once the deadline has passed', function () {
        $this->freezeSecond();
        $oneSecondLate = Task::factory()->create(['deadline' => now()->subSecond()]);
        Task::factory()->create(['deadline' => now()]);

        expect(Task::query()->overdue()->pluck('id')->all())->toBe([$oneSecondLate->id]);
    });
});

describe('Task::byUrgency (query scope)', function () {
    // Expected: tasks are ordered by deadline, nearest first: tomorrow, next week, next
    // month.
    it('puts the nearest deadline first', function () {
        $nextMonth = Task::factory()->create(['deadline' => now()->addMonth()]);
        $tomorrow = Task::factory()->create(['deadline' => now()->addDay()]);
        $nextWeek = Task::factory()->create(['deadline' => now()->addWeek()]);

        expect(Task::query()->byUrgency()->pluck('id')->all())->toBe([$tomorrow->id, $nextWeek->id, $nextMonth->id]);
    });

    // Expected: tasks with the same deadline are ordered newest task (highest id) first.
    it('puts the newest task first when deadlines are equal', function () {
        $deadline = now()->addDays(3)->startOfMinute();
        $older = Task::factory()->create(['deadline' => $deadline]);
        $newer = Task::factory()->create(['deadline' => $deadline]);

        expect(Task::query()->byUrgency()->pluck('id')->all())->toBe([$newer->id, $older->id]);
    });
});

/**
 * Stores a task file row (no real file is needed for relationship tests). With a work
 * update it is a proof-of-work file, without one it is a brief file.
 */
function taskRelationsAttachment(Task $task, ?TaskSubmission $update = null): TaskAttachment
{
    $attachment = (new TaskAttachment)->forceFill([
        'task_id' => $task->id,
        'task_submission_id' => $update?->id,
        'uploaded_by' => $task->created_by,
        'disk' => 'local',
        'path' => 'tasks/'.Str::uuid().'.pdf',
        'original_name' => 'drawing.pdf',
        'mime_type' => 'application/pdf',
        'size' => 1024,
    ]);
    $attachment->save();

    return $attachment;
}
