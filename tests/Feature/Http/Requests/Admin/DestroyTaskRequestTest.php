<?php

/*
 * Tests for App\Http\Requests\Admin\DestroyTaskRequest: the permission check and
 * the "tick to confirm" box before a task is deleted.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Admin/DestroyTaskRequestTest.php
 */

use App\Http\Requests\Admin\DestroyTaskRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

describe('DestroyTaskRequest::authorize', function () {
    // Expected: the administrator who manages the task is allowed to delete it.
    it('lets the administrator who manages the task delete it', function () {
        $administrator = User::factory()->admin()->create();
        $task = Task::factory()->create(['created_by' => $administrator->id]);

        $result = $this->submitFormRequest(DestroyTaskRequest::class, ['confirm_deletion' => '1'], $administrator, ['task' => $task], 'DELETE');

        expect($result->authorized)->toBeTrue();
    });

    // Expected: another administrator is refused with 404, so the task's existence is not revealed.
    it('answers "not found" to an administrator who does not manage the task', function () {
        $task = Task::factory()->create();

        $result = $this->submitFormRequest(DestroyTaskRequest::class, ['confirm_deletion' => '1'], User::factory()->admin()->create(), ['task' => $task], 'DELETE');

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(404);
    });
});

describe('DestroyTaskRequest::rules', function () {
    // Expected: the request is refused with an error on "confirm_deletion" when the box is not ticked.
    it('requires the confirmation box to be ticked', function (array $input) {
        $administrator = User::factory()->admin()->create();
        $task = Task::factory()->create(['created_by' => $administrator->id]);

        $result = $this->submitFormRequest(DestroyTaskRequest::class, $input, $administrator, ['task' => $task], 'DELETE');

        expect($result->errors)->toHaveKey('confirm_deletion');
    })->with([
        'box missing' => [[]],
        'box unticked' => [['confirm_deletion' => '0']],
    ]);

    // Expected: a ticked box ("1", "on" or "yes") passes validation.
    it('accepts the values a ticked checkbox sends', function (string $ticked) {
        $administrator = User::factory()->admin()->create();
        $task = Task::factory()->create(['created_by' => $administrator->id]);

        $result = $this->submitFormRequest(DestroyTaskRequest::class, ['confirm_deletion' => $ticked], $administrator, ['task' => $task], 'DELETE');

        expect($result->passed())->toBeTrue();
    })->with(['1', 'on', 'yes']);
});

describe('DestroyTaskRequest::messages', function () {
    // Expected: the message "Tick the box to confirm that you want to delete this task."
    it('explains what to do when the box is not ticked', function () {
        $administrator = User::factory()->admin()->create();
        $task = Task::factory()->create(['created_by' => $administrator->id]);

        $result = $this->submitFormRequest(DestroyTaskRequest::class, [], $administrator, ['task' => $task], 'DELETE');

        expect($result->error('confirm_deletion'))->toBe('Tick the box to confirm that you want to delete this task.');
    });

    // Expected: every custom message belongs to a field that has a rule, so none is silently unused.
    it('only has messages for fields that are validated', function () {
        $request = new DestroyTaskRequest;

        foreach (array_keys($request->messages()) as $key) {
            expect($request->rules())->toHaveKey(explode('.', $key)[0]);
        }
    });
});
