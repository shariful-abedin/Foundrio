<?php

/*
 * Tests for App\Models\Project: unique slugs, the main image URL, relationships and
 * query scopes (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Models/ProjectRelationsAndScopesTest.php
 */

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\FinancialTransaction;
use App\Models\Project;
use App\Models\ProjectUpdate;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

describe('Project::uniqueSlug', function () {
    // Expected: "Gulshan Tower Phase 2" → "gulshan-tower-phase-2" when no project uses it.
    it('turns the name into a URL slug when it is free', function () {
        expect(Project::uniqueSlug('Gulshan Tower Phase 2'))->toBe('gulshan-tower-phase-2');
    });

    // Expected: with "gulshan-tower" and "gulshan-tower-2" taken, the next slug is
    // "gulshan-tower-3".
    it('adds the first free number when the slug is already taken', function () {
        Project::factory()->create(['slug' => 'gulshan-tower']);
        Project::factory()->create(['slug' => 'gulshan-tower-2']);

        expect(Project::uniqueSlug('Gulshan Tower'))->toBe('gulshan-tower-3');
    });

    // Expected: a deleted project still holds its slug, so the new one becomes
    // "banani-residence-2".
    it('counts deleted projects as using their slug', function () {
        Project::factory()->create(['slug' => 'banani-residence'])->delete();

        expect(Project::uniqueSlug('Banani Residence'))->toBe('banani-residence-2');
    });

    // Expected: a name with no letters or digits gives "project", then "project-2" once
    // "project" is taken.
    it('falls back to "project" for a name that gives an empty slug', function () {
        expect(Project::uniqueSlug('???'))->toBe('project');

        Project::factory()->create(['slug' => 'project']);

        expect(Project::uniqueSlug('!!!'))->toBe('project-2');
    });

    // Expected: a 250-character name gives a slug of at most 180 characters.
    it('shortens a very long name to 180 characters', function () {
        expect(strlen(Project::uniqueSlug(str_repeat('a', 250))))->toBe(180);
    });
});

describe('Project::mainImageUrl', function () {
    // Expected: the public-disk URL of the stored main image, ending in
    // "/storage/projects/gulshan/main.jpg".
    it('gives the public URL of the main image', function () {
        Storage::fake('public');
        $project = Project::factory()->create(['main_image_path' => 'projects/gulshan/main.jpg']);

        expect($project->mainImageUrl())
            ->toBe(Storage::disk('public')->url('projects/gulshan/main.jpg'))
            ->toEndWith('/storage/projects/gulshan/main.jpg');
    });

    // Expected: null when the project has no main image (null or empty path).
    it('is null when the project has no main image', function (?string $path) {
        Storage::fake('public');
        $project = Project::factory()->create(['main_image_path' => $path]);

        expect($project->mainImageUrl())->toBeNull();
    })->with(['no path' => [null], 'empty path' => ['']]);
});

describe('Project::images', function () {
    // Expected: images come back by sort_order (0, 1, 2), not in the order they were
    // added.
    it('lists the gallery images by their sort order', function () {
        $project = Project::factory()->create();
        $project->images()->create(['path' => 'p/c.jpg', 'alt_text' => 'Third', 'sort_order' => 2]);
        $project->images()->create(['path' => 'p/a.jpg', 'alt_text' => 'First', 'sort_order' => 0]);
        $project->images()->create(['path' => 'p/b.jpg', 'alt_text' => 'Second', 'sort_order' => 1]);

        expect($project->images()->pluck('alt_text')->all())->toBe(['First', 'Second', 'Third']);
    });

    // Expected: images with the same sort order keep the order they were added (lower id
    // first), and another project's images are not included.
    it('breaks sort-order ties by id and keeps to its own project', function () {
        $project = Project::factory()->create();
        $other = Project::factory()->create();
        $first = $project->images()->create(['path' => 'p/1.jpg', 'alt_text' => 'Added first', 'sort_order' => 0]);
        $second = $project->images()->create(['path' => 'p/2.jpg', 'alt_text' => 'Added second', 'sort_order' => 0]);
        $other->images()->create(['path' => 'o/1.jpg', 'alt_text' => 'Other project', 'sort_order' => 0]);

        expect($project->images()->pluck('id')->all())->toBe([$first->id, $second->id]);
    });
});

describe('Project::manager', function () {
    // Expected: the administrator named in manager_id.
    it('returns the responsible administrator', function () {
        $manager = User::factory()->admin()->create();
        $project = Project::factory()->managedBy($manager)->create();

        expect($project->manager->is($manager))->toBeTrue();
    });

    // Expected: a deleted administrator is still returned; a project with no manager gives
    // null.
    it('still finds a deleted administrator, and is null without a manager', function () {
        $manager = User::factory()->admin()->create();
        $project = Project::factory()->managedBy($manager)->create();
        $manager->delete();

        expect($project->fresh()->manager?->id)->toBe($manager->id)
            ->and(Project::factory()->managedBy(null)->create()->manager)->toBeNull();
    });
});

describe('Project::members', function () {
    // Expected: both team members, each with the administrator who added them in
    // pivot assigned_by.
    it('lists the team members with who added them', function () {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->managedBy($admin)->create();
        [$first, $second] = User::factory()->employee()->count(2)->create();
        $project->members()->attach([$first->id => ['assigned_by' => $admin->id], $second->id => ['assigned_by' => $admin->id]]);

        $members = $project->members()->orderBy('users.id')->get();

        expect($members->pluck('id')->all())->toBe([$first->id, $second->id])
            ->and($members->pluck('pivot.assigned_by')->unique()->all())->toBe([$admin->id]);
    });

    // Expected: the pivot row records when the member was added (created_at set), and
    // an employee on another project's team is not a member.
    it('timestamps each membership and keeps to its own team', function () {
        $project = Project::factory()->create();
        $member = User::factory()->employee()->create();
        $outsider = User::factory()->employee()->create();
        $project->members()->attach($member->id);
        Project::factory()->create()->members()->attach($outsider->id);

        $members = $project->members()->get();

        expect($members->pluck('id')->all())->toBe([$member->id])
            ->and($members->first()->pivot->created_at)->not->toBeNull();
    });
});

describe('Project::tasks', function () {
    // Expected: only the two tasks filed under this project.
    it('lists the tasks filed under the project', function () {
        $project = Project::factory()->create();
        $tasks = Task::factory()->count(2)->create(['project_id' => $project->id]);
        Task::factory()->create(['project_id' => Project::factory()->create()->id]);
        Task::factory()->create(['project_id' => null]);

        expect($project->tasks()->orderBy('id')->pluck('id')->all())->toBe($tasks->pluck('id')->all());
    });

    // Expected: a deleted task is no longer listed (1 task left of 2).
    it('leaves out deleted tasks', function () {
        $project = Project::factory()->create();
        $kept = Task::factory()->create(['project_id' => $project->id]);
        Task::factory()->create(['project_id' => $project->id])->delete();

        expect($project->tasks()->pluck('id')->all())->toBe([$kept->id]);
    });
});

describe('Project::updates', function () {
    // Expected: the project's two progress notes, not the note on another project.
    it('lists the progress notes posted on the project', function () {
        $project = Project::factory()->create();
        $notes = ProjectUpdate::factory()->count(2)->for($project)->create();
        ProjectUpdate::factory()->create();

        expect($project->updates()->orderBy('id')->pluck('id')->all())->toBe($notes->pluck('id')->all());
    });

    // Expected: an empty list for a project nobody has posted on.
    it('is empty for a project without progress notes', function () {
        ProjectUpdate::factory()->create();

        expect(Project::factory()->create()->updates()->count())->toBe(0);
    });
});

describe('Project::transactions', function () {
    // Expected: only the ledger entries linked to this project (2 of 3).
    it('lists the ledger entries linked to the project', function () {
        $project = Project::factory()->create();
        $linked = FinancialTransaction::factory()->count(2)->create(['project_id' => $project->id]);
        FinancialTransaction::factory()->create(['project_id' => null]);

        expect($project->transactions()->orderBy('id')->pluck('id')->all())->toBe($linked->pluck('id')->all());
    });

    // Expected: a deleted entry is left out, so revenue for the project totals 5000.00.
    it('leaves out deleted entries when totalling the project', function () {
        $project = Project::factory()->create();
        FinancialTransaction::factory()->revenue(5000)->create(['project_id' => $project->id]);
        FinancialTransaction::factory()->revenue(9000)->create(['project_id' => $project->id])->delete();

        expect((float) $project->transactions()->sum('amount'))->toBe(5000.0);
    });
});

describe('Project::creator', function () {
    // Expected: the user in created_by.
    it('returns the user who created the project', function () {
        $creator = User::factory()->superAdmin()->create();
        $project = Project::factory()->create(['created_by' => $creator->id]);

        expect($project->creator->is($creator))->toBeTrue();
    });

    // Expected: a deleted creator is still returned; no creator gives null.
    it('still finds a deleted creator, and is null when nobody is recorded', function () {
        $creator = User::factory()->admin()->create();
        $project = Project::factory()->create(['created_by' => $creator->id]);
        $creator->delete();

        expect($project->fresh()->creator?->id)->toBe($creator->id)
            ->and(Project::factory()->create(['created_by' => null])->creator)->toBeNull();
    });
});

describe('Project::editor', function () {
    // Expected: the user in updated_by, not the creator.
    it('returns the user who last edited the project', function () {
        $creator = User::factory()->admin()->create();
        $editor = User::factory()->superAdmin()->create();
        $project = Project::factory()->create(['created_by' => $creator->id, 'updated_by' => $editor->id]);

        expect($project->editor->is($editor))->toBeTrue();
    });

    // Expected: a deleted editor is still returned; no editor gives null.
    it('still finds a deleted editor, and is null when nobody has edited it', function () {
        $editor = User::factory()->admin()->create();
        $project = Project::factory()->create(['updated_by' => $editor->id]);
        $editor->delete();

        expect($project->fresh()->editor?->id)->toBe($editor->id)
            ->and(Project::factory()->create(['updated_by' => null])->editor)->toBeNull();
    });
});

describe('Project::withTaskProgress (query scope)', function () {
    // Expected: tasks_count 5 and done_tasks_count 2 (Completed and Approved count as done;
    // Pending, In Progress and Revision Required do not).
    it('adds the number of tasks and the number that are done', function () {
        $project = Project::factory()->create();
        foreach ([TaskStatus::Pending, TaskStatus::InProgress, TaskStatus::RevisionRequired, TaskStatus::Completed, TaskStatus::Approved] as $status) {
            Task::factory()->status($status)->create(['project_id' => $project->id]);
        }

        $loaded = Project::query()->whereKey($project->id)->withTaskProgress()->sole();

        expect($loaded->tasks_count)->toBe(5)
            ->and($loaded->done_tasks_count)->toBe(2);
    });

    // Expected: each project gets its own counts (2/1 and 0/0), and a deleted task is not
    // counted.
    it('counts each project separately and ignores deleted tasks', function () {
        $busy = Project::factory()->create();
        $empty = Project::factory()->create();
        Task::factory()->create(['project_id' => $busy->id]);
        Task::factory()->status(TaskStatus::Completed)->create(['project_id' => $busy->id]);
        Task::factory()->status(TaskStatus::Completed)->create(['project_id' => $busy->id])->delete();

        $counts = Project::query()->withTaskProgress()->get()->keyBy('id');

        expect([$counts[$busy->id]->tasks_count, $counts[$busy->id]->done_tasks_count])->toBe([2, 1])
            ->and([$counts[$empty->id]->tasks_count, $counts[$empty->id]->done_tasks_count])->toBe([0, 0]);
    });
});

describe('Project::visibleTo (query scope)', function () {
    // Expected: a super administrator sees all three projects, including unmanaged ones.
    it('shows a super administrator every project', function () {
        $admin = User::factory()->admin()->create();
        Project::factory()->managedBy($admin)->create();
        Project::factory()->managedBy(User::factory()->admin()->create())->create();
        Project::factory()->managedBy(null)->create();

        expect(Project::query()->visibleTo(User::factory()->superAdmin()->create())->count())->toBe(3);
    });

    // Expected: an administrator sees only the project they manage; an employee sees none.
    it('limits an administrator to their own projects and shows employees none', function () {
        $admin = User::factory()->admin()->create();
        $own = Project::factory()->managedBy($admin)->create();
        Project::factory()->managedBy(User::factory()->admin()->create())->create();
        Project::factory()->managedBy(null)->create();
        $employee = User::factory()->employee()->create();
        $own->members()->attach($employee->id);

        expect(Project::query()->visibleTo($admin)->pluck('id')->all())->toBe([$own->id])
            ->and(Project::query()->visibleTo($employee)->count())->toBe(0);
    });
});

describe('Project::involving (query scope)', function () {
    // Expected: the project the employee is a team member of, and the project where they
    // have a task, but not a third project.
    it('finds projects the employee is on the team of or has tasks in', function () {
        $employee = User::factory()->employee()->create();
        $teamProject = Project::factory()->create();
        $teamProject->members()->attach($employee->id);
        $taskProject = Project::factory()->create();
        Task::factory()->assignedTo($employee)->create(['project_id' => $taskProject->id]);
        Project::factory()->create();

        expect(Project::query()->involving($employee)->orderBy('id')->pluck('id')->all())
            ->toBe([$teamProject->id, $taskProject->id]);
    });

    // Expected: another employee's team membership and tasks do not involve this employee,
    // and a project that matches both ways is listed once.
    it('ignores other employees\' work and lists a project once', function () {
        $employee = User::factory()->employee()->create();
        $colleague = User::factory()->employee()->create();
        $shared = Project::factory()->create();
        $shared->members()->attach($employee->id);
        Task::factory()->assignedTo($employee)->create(['project_id' => $shared->id]);
        $colleagueProject = Project::factory()->create();
        $colleagueProject->members()->attach($colleague->id);
        Task::factory()->assignedTo($colleague)->create(['project_id' => $colleagueProject->id]);

        expect(Project::query()->involving($employee)->pluck('id')->all())->toBe([$shared->id]);
    });
});

describe('Project::ongoing (query scope)', function () {
    // Expected: projects In Design or Under Construction are listed.
    it('includes projects in design or under construction', function () {
        $design = Project::factory()->status(ProjectStatus::InDesign)->create();
        $construction = Project::factory()->status(ProjectStatus::UnderConstruction)->create();

        expect(Project::query()->ongoing()->orderBy('id')->pluck('id')->all())->toBe([$design->id, $construction->id]);
    });

    // Expected: Pending and Completed projects are left out (count 0).
    it('leaves out pending and completed projects', function () {
        Project::factory()->status(ProjectStatus::Pending)->create();
        Project::factory()->status(ProjectStatus::Completed)->create();

        expect(Project::query()->ongoing()->count())->toBe(0);
    });
});

describe('Project::published (query scope)', function () {
    // Expected: only the project marked is_published is listed.
    it('includes only projects published to the website', function () {
        $published = Project::factory()->create(['is_published' => true]);
        Project::factory()->create(['is_published' => false]);

        expect(Project::query()->published()->pluck('id')->all())->toBe([$published->id]);
    });

    // Expected: a featured but unpublished project is still left out.
    it('does not treat a featured project as published', function () {
        Project::factory()->create(['is_published' => false, 'is_featured' => true]);

        expect(Project::query()->published()->count())->toBe(0);
    });
});

describe('Project::featured (query scope)', function () {
    // Expected: only the project marked is_featured is listed.
    it('includes only featured projects', function () {
        $featured = Project::factory()->create(['is_featured' => true]);
        Project::factory()->create(['is_featured' => false]);

        expect(Project::query()->featured()->pluck('id')->all())->toBe([$featured->id]);
    });

    // Expected: combined with published(), only the project that is both featured and
    // published remains (1 of 3).
    it('narrows to featured and published projects when combined with published', function () {
        $both = Project::factory()->create(['is_featured' => true, 'is_published' => true]);
        Project::factory()->create(['is_featured' => true, 'is_published' => false]);
        Project::factory()->create(['is_featured' => false, 'is_published' => true]);

        expect(Project::query()->published()->featured()->pluck('id')->all())->toBe([$both->id]);
    });
});

describe('Project::ordered (query scope)', function () {
    // Expected: projects come back by sort_order 1, 2, 3 whatever their completion dates.
    it('orders by the manual sort order first', function () {
        $third = Project::factory()->create(['sort_order' => 3, 'completion_date' => '2026-01-01']);
        $first = Project::factory()->create(['sort_order' => 1, 'completion_date' => '2020-01-01']);
        $second = Project::factory()->create(['sort_order' => 2, 'completion_date' => '2025-01-01']);

        expect(Project::query()->ordered()->pluck('id')->all())->toBe([$first->id, $second->id, $third->id]);
    });

    // Expected: with equal sort orders the most recently completed project comes first,
    // and with equal dates too the newest record (highest id) comes first.
    it('breaks ties by newest completion date, then newest record', function () {
        $older = Project::factory()->create(['sort_order' => 0, 'completion_date' => '2024-05-01']);
        $sameDateFirst = Project::factory()->create(['sort_order' => 0, 'completion_date' => '2025-05-01']);
        $sameDateSecond = Project::factory()->create(['sort_order' => 0, 'completion_date' => '2025-05-01']);

        expect(Project::query()->ordered()->pluck('id')->all())->toBe([$sameDateSecond->id, $sameDateFirst->id, $older->id]);
    });
});
