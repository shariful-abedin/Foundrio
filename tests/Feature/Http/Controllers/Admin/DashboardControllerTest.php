<?php

use App\Enums\InquiryStatus;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\FinancialTransaction;
use App\Models\Inquiry;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('updates the inquiry totals as soon as an inquiry changes status', function () {
    $admin = User::factory()->admin()->create();
    $inquiry = Inquiry::factory()->status(InquiryStatus::New)->read()->create();
    Inquiry::factory()->status(InquiryStatus::New)->read()->create();

    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertSeeTextInOrder(['Inquiries received', '2', 'New inquiries', '2', 'In progress', '0', 'Completed', '0']);

    $this->actingAs($admin)->patch(route('admin.inquiries.status', $inquiry), ['status' => InquiryStatus::InProgress->value]);

    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertSeeTextInOrder(['Inquiries received', '2', 'New inquiries', '1', 'In progress', '1', 'Completed', '0']);
});

it('totals the project inquiries by status', function () {
    Inquiry::factory()->count(2)->status(InquiryStatus::New)->create();
    Inquiry::factory()->status(InquiryStatus::New)->read()->create();
    Inquiry::factory()->status(InquiryStatus::Reviewed)->read()->create();
    Inquiry::factory()->count(3)->status(InquiryStatus::InProgress)->read()->create();
    Inquiry::factory()->status(InquiryStatus::Completed)->read()->create();
    Inquiry::factory()->contactMessage()->create();
    Inquiry::factory()->trashed()->create();

    $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'));

    $response->assertOk();
    $response->assertSeeTextInOrder([
        'Inquiries received', '8',
        'New inquiries', '3', '2 not yet opened',
        'In progress', '3',
        'Completed', '1',
    ]);
});

it('lists the six most recent project inquiries, newest first', function () {
    $this->freezeTime();
    $inquiries = Inquiry::factory()
        ->count(7)
        ->sequence(fn ($sequence) => ['subject' => 'Project '.($sequence->index + 1), 'created_at' => now()->subDays(7 - $sequence->index)])
        ->create();

    $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'));

    $response->assertSeeTextInOrder(['Project 7', 'Project 6', 'Project 5', 'Project 4', 'Project 3', 'Project 2']);
    $response->assertDontSeeText('Project 1');
    $response->assertSee('href="'.route('admin.inquiries.show', $inquiries->last()).'"', escape: false);
});

it('explains where inquiries come from when there are none yet', function () {
    $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'));

    $response->assertSeeText('No project inquiries yet');
    $response->assertSee('href="'.route('project-inquiry.create').'"', escape: false);
});

it('links to the inquiry list, the logout action and the website', function () {
    $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'));

    $response->assertSee('href="'.route('admin.inquiries.index').'"', escape: false);
    $response->assertSee('action="'.route('admin.logout').'"', escape: false);
    $response->assertSee('href="'.route('home').'"', escape: false);
    $response->assertSee('<meta name="robots" content="noindex, nofollow">', escape: false);
});

it('shows a super administrator the company totals, including finances', function () {
    $administrator = User::factory()->admin()->create();
    User::factory()->count(3)->managedBy($administrator)->create();
    User::factory()->managedBy($administrator)->inactive()->create();
    Project::factory()->count(2)->status(ProjectStatus::UnderConstruction)->create();
    Project::factory()->status(ProjectStatus::Completed)->create();
    Task::factory()->count(2)->create(['created_by' => $administrator->id]);
    Task::factory()->overdue()->create(['created_by' => $administrator->id]);
    Task::factory()->status(TaskStatus::Completed)->create(['created_by' => $administrator->id]);
    FinancialTransaction::factory()->revenue(800000)->create();
    FinancialTransaction::factory()->expense(300000)->create();

    $response = $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.dashboard'));

    $response->assertOk();
    $response->assertSeeTextInOrder([
        'Total employees', '4', '3 active',
        'Total admins', '1',
        'Active projects', '2',
        'Completed projects', '1',
        'Pending tasks', '3', '1 overdue',
        'Completed tasks', '1',
        'Total revenue', 'BDT 800,000.00',
        'Total expenses', 'BDT 300,000.00',
        'Company balance', 'BDT 500,000.00',
    ]);
});

it('shows an administrator only their own employees, projects and tasks', function () {
    $administrator = User::factory()->admin()->create();
    $employee = User::factory()->managedBy($administrator)->create(['name' => 'Mehjabin Rahman']);
    Task::factory()->assignedTo($employee)->create(['title' => 'My team task', 'created_by' => $administrator->id]);
    Task::factory()->create(['title' => 'Another team task']);

    $response = $this->actingAs($administrator)->get(route('admin.dashboard'));

    $response->assertSeeTextInOrder(['My employees', '1', 'Pending tasks', '1']);
    $response->assertSeeText('Mehjabin Rahman');
    $response->assertSeeText('My team task');
    $response->assertDontSeeText('Another team task');
    $response->assertDontSee(route('admin.finance.index'));
    $response->assertDontSee(route('admin.admins.index'));
});

it('lists what needs the administrator\'s attention before the figures', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    Inquiry::factory()->status(InquiryStatus::New)->create();
    Task::factory()->overdue()->create();
    $task = Task::factory()->create();
    $superAdmin->notify(new TaskAssigned($task, $task->creator));

    $response = $this->actingAs($superAdmin)->get(route('admin.dashboard'));

    $response->assertOk();
    $response->assertSeeTextInOrder([
        'Needs your attention',
        '1', 'New inquiry', '1 not yet opened',
        '1', 'Overdue task', 'Open past their deadline',
        '1', 'Unread notification', 'Task updates and comments for you',
        'Company at a glance',
    ]);
    $response->assertSee(route('admin.inquiries.index', ['status' => InquiryStatus::New->value]));
    $response->assertSee(route('admin.tasks.index', ['overdue' => 1]));
    $response->assertDontSeeText('You are all caught up.');
});

it('tells an administrator when nothing needs their attention', function () {
    $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'));

    $response->assertSeeTextInOrder([
        'Needs your attention', 'You are all caught up.',
        'No new requests from the website', 'Every open task is on schedule', 'You have read everything',
        'Your figures',
    ]);
});

it('shows how many project inquiries nobody has opened in the navigation', function () {
    Inquiry::factory()->count(2)->create();
    Inquiry::factory()->read()->create();

    $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'));

    $response->assertSeeInOrder(['<span>Project inquiries</span>', '2<span class="sr-only"> unread</span>'], false);
});

it('marks which panel the workspace is showing', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))
        ->assertSee('data-panel="admin"', false);

    $this->actingAs(User::factory()->employee()->create())->get(route('employee.dashboard'))
        ->assertSee('data-panel="employee"', false)
        ->assertDontSee('data-panel="admin"', false);
});

it('shows administrators a top bar with the current page and their unread notifications', function () {
    $administrator = User::factory()->admin()->create();
    $task = Task::factory()->create();
    $administrator->notify(new TaskAssigned($task, $task->creator));
    $administrator->notify(new TaskAssigned($task, $task->creator));

    $response = $this->actingAs($administrator)->get(route('admin.dashboard'));

    $response->assertSeeInOrder(['aria-label="Breadcrumb"', 'Admin panel', 'Dashboard', 'Notifications, 2 unread'], false);
    $response->assertSee(route('workspace.notifications.index'));
});

it('shows employees the same top bar, named after their own workspace', function () {
    $this->actingAs(User::factory()->employee()->create())->get(route('employee.dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['aria-label="Breadcrumb"', 'My workspace', 'My dashboard'], false)
        ->assertDontSeeText('Admin panel');
});
