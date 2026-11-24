<?php

/*
 * Tests for App\Http\Controllers\Admin\DashboardController: which dashboard each
 * administrator role gets, the upcoming-task list, the recent activity and the
 * project inquiry totals (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Admin/DashboardControllerOverviewTest.php
 */

use App\Enums\AuditEvent;
use App\Enums\InquiryStatus;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Inquiry;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('DashboardController::__invoke', function () {
    // Expected: a super administrator gets the "admin.dashboard.super-admin" view with
    // the finances; an administrator gets "admin.dashboard.admin" with their team and no
    // finances at all.
    it('gives each administrator role its own dashboard, with finances for super administrators only', function () {
        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewIs('admin.dashboard.super-admin')
            ->assertViewHas('finances')
            ->assertViewHas('recentActivity');

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewIs('admin.dashboard.admin')
            ->assertViewHas('team')
            ->assertViewMissing('finances')
            ->assertViewMissing('monthlyFinancials');
    });

    // Expected: "upcoming tasks" holds the administrator's six open tasks with the nearest
    // deadlines, nearest first; a finished task and another administrator's task are left
    // out even though their deadlines are earlier.
    it('lists at most six of the administrator\'s open tasks, nearest deadline first', function () {
        $this->freezeTime();
        $administrator = User::factory()->admin()->create();
        foreach (range(1, 8) as $day) {
            Task::factory()->create(['title' => "Due in {$day} days", 'created_by' => $administrator->id, 'deadline' => now()->addDays($day)]);
        }
        Task::factory()->status(TaskStatus::Completed)->create(['title' => 'Finished early', 'created_by' => $administrator->id, 'deadline' => now()->addHour()]);
        Task::factory()->create(['title' => 'Not mine', 'deadline' => now()->addHour()]);

        $this->actingAs($administrator)->get(route('admin.dashboard'))
            ->assertViewHas('upcomingTasks', fn ($tasks): bool => $tasks->pluck('title')->all() === [
                'Due in 1 days', 'Due in 2 days', 'Due in 3 days', 'Due in 4 days', 'Due in 5 days', 'Due in 6 days',
            ]);
    });

    // Expected: the super administrator's "recent activity" holds the 8 newest of 10 log
    // entries, newest first ("Entry 10" down to "Entry 3").
    it('shows the super administrator the eight newest activity entries', function () {
        $administrator = User::factory()->admin()->create();
        foreach (range(1, 10) as $number) {
            ActivityLog::query()->create(['user_id' => $administrator->id, 'event' => AuditEvent::TaskUpdated, 'description' => "Entry {$number}"]);
        }

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.dashboard'))
            ->assertViewHas('recentActivity', fn ($entries): bool => $entries->pluck('description')->all() === [
                'Entry 10', 'Entry 9', 'Entry 8', 'Entry 7', 'Entry 6', 'Entry 5', 'Entry 4', 'Entry 3',
            ]);
    });
});

describe('DashboardController::inquirySummary (private, via the dashboard)', function () {
    // Expected: with only a contact message and a deleted project inquiry, every total is
    // 0: total 0, new 0, unread 0, in progress 0, completed 0.
    it('counts nothing when there are no live project inquiries', function () {
        Inquiry::factory()->contactMessage()->create();
        Inquiry::factory()->trashed()->create();

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))
            ->assertViewHas('inquirySummary', ['total' => 0, 'new' => 0, 'unread' => 0, 'in_progress' => 0, 'completed' => 0]);
    });

    // Expected: total 5 (the reviewed one counts only here), new 1, unread 2 (every
    // unopened inquiry, whatever its status), in progress 1, completed 2.
    it('counts unopened inquiries separately from their status', function () {
        Inquiry::factory()->status(InquiryStatus::New)->create();
        Inquiry::factory()->status(InquiryStatus::InProgress)->create();
        Inquiry::factory()->status(InquiryStatus::Reviewed)->read()->create();
        Inquiry::factory()->count(2)->status(InquiryStatus::Completed)->read()->create();

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.dashboard'))
            ->assertViewHas('inquirySummary', ['total' => 5, 'new' => 1, 'unread' => 2, 'in_progress' => 1, 'completed' => 2]);
    });
});
