<?php

/*
 * Tests for App\Http\Requests\Admin\StoreProjectUpdateRequest: posting a progress
 * note on a project.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Admin/StoreProjectUpdateRequestTest.php
 */

use App\Http\Requests\Admin\StoreProjectUpdateRequest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

describe('StoreProjectUpdateRequest::authorize', function () {
    // Expected: the administrator responsible for the project may post an update.
    it('lets the responsible administrator post an update', function () {
        $manager = User::factory()->admin()->create();

        $result = $this->submitFormRequest(StoreProjectUpdateRequest::class, ['body' => 'Piling finished.'], $manager, ['project' => Project::factory()->managedBy($manager)->create()]);

        expect($result->authorized)->toBeTrue();
    });

    // Expected: another administrator gets 404.
    it('answers "not found" to another administrator', function () {
        $project = Project::factory()->managedBy(User::factory()->admin()->create())->create();

        $result = $this->submitFormRequest(StoreProjectUpdateRequest::class, ['body' => 'Piling finished.'], User::factory()->admin()->create(), ['project' => $project]);

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(404);
    });
});

describe('StoreProjectUpdateRequest::rules', function () {
    // Expected: a note of exactly 5000 characters passes.
    it('accepts a note of up to 5000 characters', function () {
        $manager = User::factory()->admin()->create();

        $result = $this->submitFormRequest(StoreProjectUpdateRequest::class, ['body' => str_repeat('a', 5000)], $manager, ['project' => Project::factory()->managedBy($manager)->create()]);

        expect($result->passed())->toBeTrue();
    });

    // Expected: a note of 5001 characters fails on "body".
    it('refuses a note longer than 5000 characters', function () {
        $manager = User::factory()->admin()->create();

        $result = $this->submitFormRequest(StoreProjectUpdateRequest::class, ['body' => str_repeat('a', 5001)], $manager, ['project' => Project::factory()->managedBy($manager)->create()]);

        expect($result->errors)->toHaveKey('body');
    });
});

describe('StoreProjectUpdateRequest::messages', function () {
    // Expected: the message "Write the update before posting it." for an empty note.
    it('asks for the update text when the note is empty', function () {
        $manager = User::factory()->admin()->create();

        $result = $this->submitFormRequest(StoreProjectUpdateRequest::class, ['body' => ''], $manager, ['project' => Project::factory()->managedBy($manager)->create()]);

        expect($result->error('body'))->toBe('Write the update before posting it.');
    });

    // Expected: every custom message belongs to a field that has a rule.
    it('only has messages for fields that are validated', function () {
        $request = new StoreProjectUpdateRequest;

        foreach (array_keys($request->messages()) as $key) {
            expect($request->rules())->toHaveKey(explode('.', $key)[0]);
        }
    });
});
