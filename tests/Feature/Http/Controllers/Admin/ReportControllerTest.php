<?php

use App\Enums\AuditEvent;
use App\Enums\TaskStatus;
use App\Models\FinancialTransaction;
use App\Models\Task;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('reports each employee\'s completion and on-time rates', function () {
    $administrator = User::factory()->admin()->create();
    $employee = User::factory()->managedBy($administrator)->create(['name' => 'Arif Hossain']);
    Task::factory()->assignedTo($employee)->create(['status' => TaskStatus::Completed, 'deadline' => now()->addDay(), 'completed_at' => now()]);
    Task::factory()->assignedTo($employee)->create(['status' => TaskStatus::Approved, 'deadline' => now()->subDays(3), 'completed_at' => now()->subDay()]);
    Task::factory()->overdue()->assignedTo($employee)->create();
    Task::factory()->assignedTo($employee)->create();

    $response = $this->actingAs($administrator)->get(route('admin.reports.index'));

    $response->assertOk();
    // Assigned, completed, pending, overdue, completion rate, on-time rate.
    $response->assertSeeTextInOrder(['Arif Hossain', '4', '2', '2', '1', '50%', '50%']);
});

it('includes the monthly financial report for super administrators', function () {
    $this->travelTo('2026-11-15');
    FinancialTransaction::factory()->revenue(900000)->create(['transaction_date' => '2026-10-05']);
    FinancialTransaction::factory()->expense(400000)->create(['transaction_date' => '2026-10-20']);

    $response = $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.reports.index'));

    $response->assertOk();
    $response->assertSeeText('Monthly financial report');
    $response->assertSeeTextInOrder(['October 2026', 'BDT 900,000.00', 'BDT 400,000.00', 'BDT 500,000.00']);
});

it('opens the company-wide activity log to super administrators with filters', function () {
    $administrator = User::factory()->admin()->create(['name' => 'Tanvir Ahmed']);
    $task = Task::factory()->create(['created_by' => $administrator->id]);
    app(ActivityLogger::class)->log(AuditEvent::TaskCreated, 'Created task for the lobby', $task, actor: $administrator);
    app(ActivityLogger::class)->log(AuditEvent::Login, 'Signed in', $administrator, actor: $administrator);

    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)->get(route('admin.activity.index', ['user' => $administrator->id]))
        ->assertOk()->assertSeeText('Created task for the lobby')->assertSeeText('Signed in');
    $this->actingAs($superAdmin)->get(route('admin.activity.index', ['group' => 'task']))
        ->assertSeeText('Created task for the lobby')->assertDontSeeText('Signed in');
});

it('names each activity log event in plain words', function () {
    $administrator = User::factory()->admin()->create();
    app(ActivityLogger::class)->log(AuditEvent::LoginFailed, 'Failed sign-in attempt', $administrator, actor: $administrator);

    $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.activity.index'))
        ->assertOk()
        ->assertSeeText('Auth — login failed')
        ->assertDontSeeText(AuditEvent::LoginFailed->value);
});
