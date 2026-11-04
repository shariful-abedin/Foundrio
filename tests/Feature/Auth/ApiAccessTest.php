<?php

use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
| Who may call the JSON API under /api/v1. Placeholders are replaced with
| real records so each route gets past model binding and reaches its access
| checks.
*/

/**
 * @return array{administrator: User, employee: User, task: Task}
 */
function apiRecords(): array
{
    $administrator = User::factory()->admin()->create();
    $employee = User::factory()->managedBy($administrator)->create();

    return [
        'administrator' => $administrator,
        'employee' => $employee,
        'task' => Task::factory()->assignedTo($employee)->create(['created_by' => $administrator->id]),
    ];
}

/**
 * @param  array{administrator: User, employee: User, task: Task}  $records
 */
function apiPath(string $path, array $records): string
{
    return strtr($path, ['{employee}' => (string) $records['employee']->id, '{task}' => (string) $records['task']->id]);
}

dataset('api endpoints', [
    'create an employee' => ['POST', '/api/v1/employees'],
    'view an employee' => ['GET', '/api/v1/employees/{employee}'],
    'update an employee' => ['PUT', '/api/v1/employees/{employee}'],
    'deactivate an employee' => ['PATCH', '/api/v1/employees/{employee}/status'],
    'create a task' => ['POST', '/api/v1/tasks'],
    'view a task' => ['GET', '/api/v1/tasks/{task}'],
    'update a task' => ['PUT', '/api/v1/tasks/{task}'],
    'delete a task' => ['DELETE', '/api/v1/tasks/{task}'],
    'replace a task\'s assignment' => ['PUT', '/api/v1/tasks/{task}/assignment'],
    'remove an employee from a task' => ['DELETE', '/api/v1/tasks/{task}/assignees/{employee}'],
]);

it('asks guests to sign in, in JSON', function (string $method, string $path) {
    $records = apiRecords();

    $this->call($method, apiPath($path, $records))
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'Unauthenticated.']);

    expect($records['employee']->fresh()->is_active)->toBeTrue()
        ->and($records['task']->fresh()->trashed())->toBeFalse();
})->with('api endpoints');

it('forbids employees every endpoint', function (string $method, string $path) {
    $records = apiRecords();

    $this->actingAs($records['employee'])->call($method, apiPath($path, $records), ['is_active' => '0'])
        ->assertForbidden()
        ->assertJsonStructure(['message']);

    expect($records['employee']->fresh()->is_active)->toBeTrue()
        ->and($records['task']->fresh()->trashed())->toBeFalse();
})->with('api endpoints');

it('refuses a change from a signed-in session unless it carries the CSRF token', function () {
    // The suite normally skips CSRF checks; turn them back on for this test.
    $this->app->bind(PreventRequestForgery::class, fn (Application $app): PreventRequestForgery => new class($app, $app->make(Encrypter::class)) extends PreventRequestForgery
    {
        protected function runningUnitTests(): bool
        {
            return false;
        }
    });
    $records = apiRecords();
    $path = apiPath('/api/v1/tasks/{task}', $records);

    $this->actingAs($records['administrator'])->deleteJson($path, [], ['Sec-Fetch-Site' => 'cross-site'])
        ->assertStatus(419)
        ->assertJsonPath('message', 'CSRF token mismatch.');
    expect($records['task']->fresh()->trashed())->toBeFalse();

    $this->actingAs($records['administrator'])->withSession(['_token' => 'session-token'])
        ->deleteJson($path, [], ['X-CSRF-TOKEN' => 'session-token'])
        ->assertNoContent();
    expect($records['task']->fresh()->trashed())->toBeTrue();
});

it('turns away a deactivated administrator', function () {
    $records = apiRecords();
    $records['administrator']->forceFill(['is_active' => false])->save();

    $this->actingAs($records['administrator'])->getJson(apiPath('/api/v1/tasks/{task}', $records))
        ->assertForbidden()
        ->assertJsonPath('message', 'Your account is not active. Please contact an administrator.');
    $this->assertGuest();
});

it('makes an administrator replace a temporary password before using the API', function () {
    $administrator = User::factory()->admin()->withTemporaryPassword()->create();

    $this->actingAs($administrator)->postJson('/api/v1/employees', [])
        ->assertForbidden()
        ->assertJsonPath('message', 'You must change your temporary password before continuing.');
});

it('limits each user to 60 requests a minute', function () {
    $records = apiRecords();
    $path = apiPath('/api/v1/tasks/{task}', $records);

    foreach (range(1, 60) as $request) {
        $this->actingAs($records['administrator'])->getJson($path)->assertOk();
    }

    $this->actingAs($records['administrator'])->getJson($path)->assertTooManyRequests();
});
