<?php

/*
 * Tests for App\Http\Controllers\Workspace\MarkNotificationsReadController: the
 * "Mark all as read" button on the notifications page.
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Workspace/MarkNotificationsReadControllerTest.php
 */

use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('MarkNotificationsReadController::__invoke', function () {
    // Expected: only the signed-in user's notifications are marked read; a colleague's stay unread. The page says "All notifications marked as read."
    it('marks only the signed-in user\'s notifications as read', function () {
        $employee = User::factory()->employee()->create();
        $colleague = User::factory()->employee()->create();
        $task = Task::factory()->create();
        $employee->notify(new TaskAssigned($task, $task->creator));
        $colleague->notify(new TaskAssigned($task, $task->creator));

        $this->actingAs($employee)->post(route('workspace.notifications.read'))
            ->assertSessionHas('status', 'All notifications marked as read.');

        expect($employee->unreadNotifications()->count())->toBe(0)
            ->and($colleague->unreadNotifications()->count())->toBe(1);
    });

    // Expected: a visitor who is not signed in is sent to the staff sign-in page.
    it('sends a guest to the sign-in page', function () {
        $this->post(route('workspace.notifications.read'))->assertRedirect(route('admin.login'));
    });
});
