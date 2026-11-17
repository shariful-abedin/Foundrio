<?php

use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('lists the user\'s notifications with an unread count in the sidebar', function () {
    $employee = User::factory()->employee()->create();
    $task = Task::factory()->create(['title' => 'Check rebar spacing']);
    $employee->notify(new TaskAssigned($task, $task->creator));

    $response = $this->actingAs($employee)->get(route('workspace.notifications.index'));

    $response->assertOk();
    $response->assertSeeText('New task assigned');
    $response->assertSeeText('Check rebar spacing');
    $response->assertSeeText('1 unread notification');
});

it('marks a notification as read and opens the task in the recipient\'s own area', function () {
    $employee = User::factory()->employee()->create();
    $task = Task::factory()->assignedTo($employee)->create();
    $employee->notify(new TaskAssigned($task, $task->creator));
    $notification = $employee->notifications()->sole();

    $response = $this->actingAs($employee)->get(route('workspace.notifications.show', $notification->id));

    $response->assertRedirect(route('employee.tasks.show', $task));
    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('marks all notifications as read', function () {
    $employee = User::factory()->employee()->create();
    $task = Task::factory()->create();
    $employee->notify(new TaskAssigned($task, $task->creator));
    $employee->notify(new TaskAssigned($task, $task->creator));

    $this->actingAs($employee)->post(route('workspace.notifications.read'))->assertRedirect(route('workspace.notifications.index'));

    expect($employee->unreadNotifications()->count())->toBe(0);
});

it('reports another user\'s notification as not found', function () {
    $owner = User::factory()->employee()->create();
    $task = Task::factory()->create();
    $owner->notify(new TaskAssigned($task, $task->creator));

    $this->actingAs(User::factory()->employee()->create())
        ->get(route('workspace.notifications.show', $owner->notifications()->sole()->id))
        ->assertNotFound();
});

/*
 * Phase 2 (Group 1) tests: one describe block per application method.
 * Run only these: php artisan test tests/Feature/Http/Controllers/Workspace/NotificationControllerTest.php --filter="NotificationController::"
 */
describe('NotificationController::index', function () {
    // Expected: 2 notifications listed, 1 unread, and the colleague's notification is
    // not shown.
    it('shows only the signed-in user\'s notifications and counts only their unread ones', function () {
        $employee = User::factory()->employee()->create();
        $colleague = User::factory()->employee()->create();
        $ownTask = Task::factory()->create(['title' => 'Check rebar spacing']);
        $employee->notify(new TaskAssigned($ownTask, $ownTask->creator));
        $employee->notify(new TaskAssigned($ownTask, $ownTask->creator));
        $employee->notifications()->first()->markAsRead();
        $otherTask = Task::factory()->create(['title' => 'Inspect the colleague site']);
        $colleague->notify(new TaskAssigned($otherTask, $otherTask->creator));

        $this->actingAs($employee)->get(route('workspace.notifications.index'))
            ->assertOk()
            ->assertViewHas('unreadCount', 1)
            ->assertViewHas('notifications', fn ($notifications): bool => $notifications->total() === 2)
            ->assertDontSeeText('Inspect the colleague site');
    });

    // Expected: 25 notifications → page 1 shows 20, page 2 shows 5.
    it('lists twenty notifications per page', function () {
        $employee = User::factory()->employee()->create();
        $task = Task::factory()->create();
        foreach (range(1, 25) as $number) {
            $employee->notify(new TaskAssigned($task, $task->creator));
        }

        $this->actingAs($employee)->get(route('workspace.notifications.index'))
            ->assertViewHas('notifications', fn ($notifications): bool => $notifications->count() === 20 && $notifications->lastPage() === 2);
        $this->actingAs($employee)->get(route('workspace.notifications.index', ['page' => 2]))
            ->assertViewHas('notifications', fn ($notifications): bool => $notifications->count() === 5);
    });
});

describe('NotificationController::show (link safety)', function () {
    // Expected: redirect to the notification list (not the outside link), and the
    // notification is marked read.
    it('never follows a link that leads outside the application, even one that starts like it', function (string $url) {
        $employee = User::factory()->employee()->create();
        $notification = $employee->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => TaskAssigned::class,
            'data' => ['title' => 'New task assigned', 'message' => 'Open me', 'url' => $url],
        ]);

        $this->actingAs($employee)->get(route('workspace.notifications.show', $notification->id))
            ->assertRedirect(route('workspace.notifications.index'));
        expect($notification->fresh()->read_at)->not->toBeNull();
    })->with([
        'another site' => 'https://evil.example/phish',
        'a look-alike host' => fn (): string => rtrim(url('/'), '/').'.evil.example/phish',
        'no link' => '',
    ]);
});
