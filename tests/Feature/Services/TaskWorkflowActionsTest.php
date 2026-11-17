<?php

/*
 * Tests for the public actions of App\Services\TaskWorkflow: creating, editing,
 * re-assigning, deleting and moving tasks, posting work updates and comments.
 * (How assignees are synced and audited was tested in Group 1, in
 * tests/Feature/Services/TaskWorkflowTest.php.)
 *
 * Run: php artisan test tests/Feature/Services/TaskWorkflowActionsTest.php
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
use App\Notifications\TaskActivityPosted;
use App\Notifications\TaskStatusChanged;
use App\Services\TaskFileStorage;
use App\Services\TaskWorkflow;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

/**
 * Task details as the admin form hands them to the workflow.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function taskDetailsForWorkflow(array $overrides = []): array
{
    return [
        'title' => 'Inspect the formwork',
        'description' => 'Check the formwork on level 4 before the pour.',
        'priority' => 'high',
        'start_date' => null,
        'deadline' => now()->addWeek()->endOfDay(),
        ...$overrides,
    ];
}

describe('TaskWorkflow::create', function () {
    // Expected: the new task is Pending, created by the administrator, linked to the project, and audited as "Created task T-… “Inspect the formwork”".
    it('creates a pending task for the project and audits it', function () {
        $administrator = User::factory()->admin()->create();
        $project = Project::factory()->managedBy($administrator)->create();

        $task = app(TaskWorkflow::class)->create($administrator, taskDetailsForWorkflow(), collect([User::factory()->managedBy($administrator)->create()]), $project);

        expect($task->fresh())
            ->status->toBe(TaskStatus::Pending)
            ->created_by->toBe($administrator->id)
            ->project_id->toBe($project->id)
            ->and(ActivityLog::where('event', AuditEvent::TaskCreated)->sole()->description)->toBe("Created task {$task->reference()} “Inspect the formwork”");
    });

    // Expected: details that try to set the status ("approved") are refused outright (status is not a fillable
    // field and the app runs models in strict mode outside production), and no task is created.
    it('refuses details that try to set the status of a new task', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();

        expect(fn () => app(TaskWorkflow::class)->create($administrator, taskDetailsForWorkflow(['status' => TaskStatus::Approved->value]), collect([$employee]), null))
            ->toThrow(MassAssignmentException::class);
        expect(Task::count())->toBe(0);
    });
});

describe('TaskWorkflow::update', function () {
    // Expected: the new title is saved and the audit entry reads "Updated task T-… “Inspect the scaffolding”" by the acting administrator.
    it('saves the new details and audits who changed them', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $task = Task::factory()->assignedTo($employee)->create(['created_by' => $administrator->id]);

        app(TaskWorkflow::class)->update($task, taskDetailsForWorkflow(['title' => 'Inspect the scaffolding']), collect([$employee]), null, $administrator);

        $entry = ActivityLog::where('event', AuditEvent::TaskUpdated)->sole();
        expect($task->fresh()->title)->toBe('Inspect the scaffolding')
            ->and($entry->description)->toBe("Updated task {$task->reference()} “Inspect the scaffolding”")
            ->and($entry->user_id)->toBe($administrator->id);
    });

    // Expected: passing no project takes the task out of its project.
    it('can take a task out of its project', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $task = Task::factory()->assignedTo($employee)->create(['created_by' => $administrator->id, 'project_id' => Project::factory()->managedBy($administrator)->create()->id]);

        app(TaskWorkflow::class)->update($task, taskDetailsForWorkflow(), collect([$employee]), null, $administrator);

        expect($task->fresh()->project_id)->toBeNull();
    });
});

describe('TaskWorkflow::assign', function () {
    // Expected: a new deadline is saved and audited as "Moved the deadline of task T-… to 5 Dec 2030", keeping the previous deadline in the entry.
    it('records a moved deadline together with the previous one', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $task = Task::factory()->assignedTo($employee)->create(['created_by' => $administrator->id, 'deadline' => Carbon::parse('2030-12-01 23:59:59')]);

        app(TaskWorkflow::class)->assign($task, collect([$employee]), Carbon::parse('2030-12-05')->endOfDay(), $administrator);

        $entry = ActivityLog::where('event', AuditEvent::TaskUpdated)->sole();
        expect($task->fresh()->deadline->toDateString())->toBe('2030-12-05')
            ->and($entry->description)->toBe("Moved the deadline of task {$task->reference()} to 5 Dec 2030")
            ->and($entry->properties['previous_deadline'])->toStartWith('2030-12-01');
    });

    // Expected: re-assigning with the same deadline writes no deadline entry.
    it('writes no deadline entry when the deadline stays the same', function () {
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $task = Task::factory()->assignedTo($employee)->create(['created_by' => $administrator->id]);

        app(TaskWorkflow::class)->assign($task, collect([$employee, User::factory()->managedBy($administrator)->create()]), $task->deadline->copy(), $administrator);

        expect(ActivityLog::where('event', AuditEvent::TaskUpdated)->count())->toBe(0)
            ->and($task->assignees()->count())->toBe(2);
    });
});

describe('TaskWorkflow::unassign', function () {
    // Expected: taking one of two employees off the task leaves exactly the other one assigned.
    it('takes only that employee off the task', function () {
        $administrator = User::factory()->admin()->create();
        [$staying, $leaving] = User::factory()->count(2)->managedBy($administrator)->create()->all();
        $task = Task::factory()->assignedTo($staying)->assignedTo($leaving)->create(['created_by' => $administrator->id]);

        app(TaskWorkflow::class)->unassign($task, $leaving, $administrator);

        expect($task->assignees()->pluck('users.id')->all())->toBe([$staying->id]);
    });

    // Expected: removing the only assignee fails with "A task needs at least one assigned employee. Assign someone else first." and they stay assigned.
    it('never leaves a task without an assignee', function () {
        $administrator = User::factory()->admin()->create();
        $only = User::factory()->managedBy($administrator)->create();
        $task = Task::factory()->assignedTo($only)->create(['created_by' => $administrator->id]);

        expect(fn () => app(TaskWorkflow::class)->unassign($task, $only, $administrator))
            ->toThrow(ValidationException::class, 'A task needs at least one assigned employee. Assign someone else first.');
        expect($task->assignees()->pluck('users.id')->all())->toBe([$only->id]);
    });
});

describe('TaskWorkflow::delete', function () {
    // Expected: the task is soft-deleted: hidden from normal lists but still stored, and audited as "Deleted task T-… “…”".
    it('hides the task but keeps it on record', function () {
        $administrator = User::factory()->admin()->create();
        $task = Task::factory()->create(['created_by' => $administrator->id, 'title' => 'Old survey']);

        app(TaskWorkflow::class)->delete($task, $administrator);

        expect(Task::find($task->id))->toBeNull()
            ->and(Task::withTrashed()->find($task->id))->not->toBeNull()
            ->and(ActivityLog::where('event', AuditEvent::TaskDeleted)->sole()->description)->toBe("Deleted task {$task->reference()} “Old survey”");
    });

    // Expected: the task's earlier history stays in the audit log after it is deleted.
    it('keeps the task\'s history in the audit log', function () {
        $administrator = User::factory()->admin()->create();
        $task = app(TaskWorkflow::class)->create($administrator, taskDetailsForWorkflow(), collect([User::factory()->managedBy($administrator)->create()]), null);

        app(TaskWorkflow::class)->delete($task, $administrator);

        expect(ActivityLog::where('subject_type', 'task')->where('subject_id', $task->id)->pluck('event')->all())
            ->toContain(AuditEvent::TaskCreated, AuditEvent::TaskDeleted);
    });
});

describe('TaskWorkflow::changeStatus', function () {
    // Expected: an employee approving their own work throws "A Employee cannot move a task from Completed to Approved." and nothing changes.
    it('refuses a move the actor\'s role does not allow', function () {
        $employee = User::factory()->employee()->create();
        $task = Task::factory()->status(TaskStatus::Completed)->assignedTo($employee)->create();

        expect(fn () => app(TaskWorkflow::class)->changeStatus($task, TaskStatus::Approved, $employee))
            ->toThrow(InvalidArgumentException::class, 'cannot move a task from Completed to Approved.');
        expect($task->fresh()->status)->toBe(TaskStatus::Completed);
    });

    // Expected: the audit entry stores from "pending" to "in_progress", and the administrator (not the employee who acted) is notified.
    it('audits the move and notifies the other people involved', function () {
        Notification::fake();
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $task = Task::factory()->assignedTo($employee)->create(['created_by' => $administrator->id]);

        app(TaskWorkflow::class)->changeStatus($task, TaskStatus::InProgress, $employee);

        expect(ActivityLog::where('event', AuditEvent::TaskStatusChanged)->sole()->properties)->toBe(['from' => 'pending', 'to' => 'in_progress']);
        Notification::assertSentTo($administrator, TaskStatusChanged::class);
        Notification::assertNotSentTo($employee, TaskStatusChanged::class);
    });

    // Expected: starting work a second time keeps the time it was first started.
    it('keeps the first start time when work is started again', function () {
        $this->freezeTime();
        $employee = User::factory()->employee()->create();
        $task = Task::factory()->assignedTo($employee)->create();
        $workflow = app(TaskWorkflow::class);

        $workflow->changeStatus($task, TaskStatus::InProgress, $employee);
        $firstStart = $task->fresh()->started_at->toDateTimeString();
        $this->travel(2)->days();
        $workflow->changeStatus($task->fresh(), TaskStatus::Pending, $employee);
        $workflow->changeStatus($task->fresh(), TaskStatus::InProgress, $employee);

        expect($task->fresh()->started_at->toDateTimeString())->toBe($firstStart);
    });
});

describe('TaskWorkflow::postUpdate', function () {
    // Expected: the work update and its 2 files are saved, audited as "Posted a work update on task T-… with 2 files", and the administrator is notified.
    it('saves the update with its files, audits it and notifies the administrator', function () {
        Storage::fake('local');
        Notification::fake();
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $task = Task::factory()->assignedTo($employee)->create(['created_by' => $administrator->id]);

        $submission = app(TaskWorkflow::class)->postUpdate($task, $employee, 'Level 4 done.', [
            UploadedFile::fake()->create('report.pdf', 20, 'application/pdf'),
            UploadedFile::fake()->image('site.jpg'),
        ]);

        expect($submission->notes)->toBe('Level 4 done.')
            ->and($submission->attachments()->count())->toBe(2)
            ->and(ActivityLog::where('event', AuditEvent::TaskUpdatePosted)->sole()->description)->toBe("Posted a work update on task {$task->reference()} with 2 files");
        Notification::assertSentTo($administrator, TaskActivityPosted::class);
    });

    // Expected: if storing the second file fails, the first stored file is removed and no update or attachment is saved.
    it('removes already stored files when saving the update fails', function () {
        Storage::fake('local');
        $this->app->instance(TaskFileStorage::class, new class extends TaskFileStorage
        {
            private int $calls = 0;

            public function store(Task $task, UploadedFile $file, User $uploader, ?TaskSubmission $submission = null): TaskAttachment
            {
                if (++$this->calls === 2) {
                    throw new RuntimeException('Disk full.');
                }

                return parent::store($task, $file, $uploader, $submission);
            }
        });
        $employee = User::factory()->employee()->create();
        $task = Task::factory()->assignedTo($employee)->create();

        expect(fn () => app(TaskWorkflow::class)->postUpdate($task, $employee, null, [
            UploadedFile::fake()->create('first.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->create('second.pdf', 10, 'application/pdf'),
        ]))->toThrow(RuntimeException::class, 'Disk full.');

        expect(Storage::disk('local')->allFiles())->toBe([])
            ->and(TaskSubmission::count())->toBe(0)
            ->and(TaskAttachment::count())->toBe(0);
    });
});

describe('TaskWorkflow::comment', function () {
    // Expected: the comment is saved for the task and author, and audited with its comment id.
    it('saves the comment and audits it', function () {
        $employee = User::factory()->employee()->create();
        $task = Task::factory()->assignedTo($employee)->create();

        $comment = app(TaskWorkflow::class)->comment($task, $employee, 'Rebar delivered.');

        expect(TaskComment::sole())
            ->body->toBe('Rebar delivered.')
            ->user_id->toBe($employee->id)
            ->task_id->toBe($task->id)
            ->and(ActivityLog::where('event', AuditEvent::TaskCommented)->sole()->properties)->toBe(['comment_id' => $comment->id]);
    });

    // Expected: the administrator who created the task is notified, the author is not.
    it('notifies the people involved except the author', function () {
        Notification::fake();
        $administrator = User::factory()->admin()->create();
        $employee = User::factory()->managedBy($administrator)->create();
        $task = Task::factory()->assignedTo($employee)->create(['created_by' => $administrator->id]);

        app(TaskWorkflow::class)->comment($task, $employee, 'Rebar delivered.');

        Notification::assertSentTo($administrator, TaskActivityPosted::class);
        Notification::assertNotSentTo($employee, TaskActivityPosted::class);
    });
});

describe('TaskWorkflow::peopleInvolved (private, via comment)', function () {
    // Expected: when the administrator comments, every other assignee is notified once.
    it('includes every assignee apart from the person acting', function () {
        Notification::fake();
        $administrator = User::factory()->admin()->create();
        [$first, $second] = User::factory()->count(2)->managedBy($administrator)->create()->all();
        $task = Task::factory()->assignedTo($first)->assignedTo($second)->create(['created_by' => $administrator->id]);

        app(TaskWorkflow::class)->comment($task, $administrator, 'Please send photos.');

        Notification::assertSentToTimes($first, TaskActivityPosted::class, 1);
        Notification::assertSentToTimes($second, TaskActivityPosted::class, 1);
        Notification::assertNotSentTo($administrator, TaskActivityPosted::class);
    });

    // Expected: a deactivated assignee is left out of the notifications.
    it('leaves deactivated accounts out', function () {
        Notification::fake();
        $administrator = User::factory()->admin()->create();
        $active = User::factory()->managedBy($administrator)->create();
        $deactivated = User::factory()->managedBy($administrator)->inactive()->create();
        $task = Task::factory()->assignedTo($active)->assignedTo($deactivated)->create(['created_by' => $administrator->id]);

        app(TaskWorkflow::class)->comment($task, $administrator, 'Please send photos.');

        Notification::assertSentTo($active, TaskActivityPosted::class);
        Notification::assertNotSentTo($deactivated, TaskActivityPosted::class);
    });
});
