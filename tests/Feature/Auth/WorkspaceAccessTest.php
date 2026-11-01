<?php

use App\Models\FinancialTransaction;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
| What happens when someone types a protected URL straight into the browser.
| Placeholders are replaced with real records so each route gets past model
| binding and reaches its access checks.
*/

/**
 * @return array{employee: User, administrator: User, project: Project, task: Task, transaction: FinancialTransaction}
 */
function workspaceRecords(): array
{
    $administrator = User::factory()->admin()->create();
    $employee = User::factory()->managedBy($administrator)->create();
    $project = Project::factory()->managedBy($administrator)->create();
    $task = Task::factory()->assignedTo($employee)->create(['created_by' => $administrator->id, 'project_id' => $project->id]);

    return [
        'employee' => $employee,
        'administrator' => $administrator,
        'project' => $project,
        'task' => $task,
        'transaction' => FinancialTransaction::factory()->create(),
    ];
}

/**
 * @param  array{employee: User, administrator: User, project: Project, task: Task, transaction: FinancialTransaction}  $records
 */
function workspacePath(string $path, array $records): string
{
    return strtr($path, [
        '{employee}' => (string) $records['employee']->id,
        '{administrator}' => (string) $records['administrator']->id,
        '{project}' => (string) $records['project']->id,
        '{task}' => (string) $records['task']->id,
        '{transaction}' => (string) $records['transaction']->id,
    ]);
}

/**
 * @return array<string, string>
 */
function adminPanelPages(): array
{
    return [
        'dashboard' => '/admin/dashboard',
        'employee list' => '/admin/employees',
        'new employee form' => '/admin/employees/create',
        'employee profile' => '/admin/employees/{employee}',
        'project list' => '/admin/projects',
        'new project form' => '/admin/projects/create',
        'project details' => '/admin/projects/{project}',
        'task list' => '/admin/tasks',
        'new task form' => '/admin/tasks/create',
        'admin task page' => '/admin/tasks/{task}',
        'reports' => '/admin/reports',
        'inquiries' => '/admin/inquiries',
    ];
}

/**
 * @return array<string, string>
 */
function superAdministratorPages(): array
{
    return [
        'administrator list' => '/admin/admins',
        'new administrator form' => '/admin/admins/create',
        'administrator profile' => '/admin/admins/{administrator}',
        'administrator edit form' => '/admin/admins/{administrator}/edit',
        'employee edit form' => '/admin/employees/{employee}/edit',
        'finance' => '/admin/finance',
        'new transaction form' => '/admin/finance/create',
        'activity log' => '/admin/activity',
    ];
}

dataset('admin panel pages', adminPanelPages());
dataset('super administrator pages', superAdministratorPages());
dataset('all staff pages', [...adminPanelPages(), ...superAdministratorPages()]);

it('sends guests from every staff page to the staff sign-in page', function (string $path) {
    $records = workspaceRecords();

    $this->get(workspacePath($path, $records))->assertRedirect(route('admin.login'));
})->with('all staff pages');

it('forbids employees every admin panel page', function (string $path) {
    $records = workspaceRecords();

    $this->actingAs($records['employee'])->get(workspacePath($path, $records))->assertForbidden();
})->with('all staff pages');

it('forbids administrators the super administrator pages', function (string $path) {
    $records = workspaceRecords();

    $this->actingAs($records['administrator'])->get(workspacePath($path, $records))->assertForbidden();
})->with('super administrator pages');

it('opens every page to a super administrator', function (string $path) {
    $records = workspaceRecords();

    $this->actingAs(User::factory()->superAdmin()->create())->get(workspacePath($path, $records))->assertOk();
})->with('all staff pages');

it('opens the admin panel pages to the administrator responsible for the records', function (string $path) {
    $records = workspaceRecords();

    $this->actingAs($records['administrator'])->get(workspacePath($path, $records))->assertOk();
})->with('admin panel pages');

it('forbids administrators the super administrator actions', function (string $method, string $path, array $payload) {
    $records = workspaceRecords();

    $response = $this->actingAs($records['administrator'])->call($method, workspacePath($path, $records), $payload);

    $response->assertForbidden();
    expect(User::query()->admins()->count())->toBe(1)
        ->and($records['employee']->fresh()->is_active)->toBeTrue()
        ->and($records['administrator']->fresh()->is_active)->toBeTrue()
        ->and(FinancialTransaction::query()->count())->toBe(1);
})->with([
    'create an administrator' => ['POST', '/admin/admins', ['name' => 'New Admin', 'email' => 'new@example.com', 'password' => 'Str0ng!Passw0rd#', 'password_confirmation' => 'Str0ng!Passw0rd#']],
    'deactivate themselves' => ['PATCH', '/admin/admins/{administrator}/status', ['is_active' => '0']],
    'deactivate an employee' => ['PATCH', '/admin/employees/{employee}/status', ['is_active' => '0']],
    'delete an employee' => ['DELETE', '/admin/employees/{employee}', ['confirm_deletion' => '1']],
    'record revenue' => ['POST', '/admin/finance', ['type' => 'revenue', 'category' => 'project_payment', 'amount' => '100', 'description' => 'x', 'transaction_date' => '2026-01-01']],
    'void a transaction' => ['DELETE', '/admin/finance/{transaction}', ['confirm_deletion' => '1']],
    'delete a project' => ['DELETE', '/admin/projects/{project}', ['confirm_deletion' => '1']],
]);

it('never resolves a super administrator account through the administrator or employee pages', function (string $path) {
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs(User::factory()->superAdmin()->create())->get(str_replace('{id}', (string) $superAdmin->id, $path))->assertNotFound();
})->with(['/admin/admins/{id}', '/admin/admins/{id}/edit', '/admin/employees/{id}', '/admin/employees/{id}/edit']);
