<?php

/*
 * Tests for App\Http\Requests\Workspace\StoreTaskCommentRequest: posting a
 * comment on a task.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Workspace/StoreTaskCommentRequestTest.php
 */

use App\Http\Requests\Workspace\StoreTaskCommentRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

describe('StoreTaskCommentRequest::authorize', function () {
    // Expected: the assigned employee may comment.
    it('lets the assigned employee comment', function () {
        $employee = User::factory()->employee()->create();

        $result = $this->submitFormRequest(StoreTaskCommentRequest::class, ['body' => 'Done with floor 3.'], $employee, ['task' => Task::factory()->assignedTo($employee)->create()]);

        expect($result->authorized)->toBeTrue();
    });

    // Expected: a colleague who is not assigned gets 404.
    it('answers "not found" to a colleague who is not assigned', function () {
        $task = Task::factory()->assignedTo(User::factory()->employee()->create())->create();

        $result = $this->submitFormRequest(StoreTaskCommentRequest::class, ['body' => 'Hello'], User::factory()->employee()->create(), ['task' => $task]);

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(404);
    });
});

describe('StoreTaskCommentRequest::rules', function () {
    // Expected: a comment of 2000 characters passes.
    it('accepts a comment of up to 2000 characters', function () {
        $employee = User::factory()->employee()->create();

        $result = $this->submitFormRequest(StoreTaskCommentRequest::class, ['body' => str_repeat('a', 2000)], $employee, ['task' => Task::factory()->assignedTo($employee)->create()]);

        expect($result->passed())->toBeTrue();
    });

    // Expected: a comment of 2001 characters fails on "body".
    it('refuses a comment longer than 2000 characters', function () {
        $employee = User::factory()->employee()->create();

        $result = $this->submitFormRequest(StoreTaskCommentRequest::class, ['body' => str_repeat('a', 2001)], $employee, ['task' => Task::factory()->assignedTo($employee)->create()]);

        expect($result->errors)->toHaveKey('body');
    });
});

describe('StoreTaskCommentRequest::messages', function () {
    // Expected: "Write a comment before posting it." for an empty comment.
    it('asks for text when the comment is empty', function () {
        $employee = User::factory()->employee()->create();

        $result = $this->submitFormRequest(StoreTaskCommentRequest::class, ['body' => ''], $employee, ['task' => Task::factory()->assignedTo($employee)->create()]);

        expect($result->error('body'))->toBe('Write a comment before posting it.');
    });

    // Expected: every custom message belongs to a field that has a rule.
    it('only has messages for fields that are validated', function () {
        $request = new StoreTaskCommentRequest;

        foreach (array_keys($request->messages()) as $key) {
            expect($request->rules())->toHaveKey(explode('.', $key)[0]);
        }
    });
});
