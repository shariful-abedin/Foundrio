<?php

/*
 * Tests for App\Http\Requests\Admin\DestroyProjectRequest: who may delete a
 * project, and the "tick to confirm" box.
 *
 * Run: php artisan test tests/Feature/Http/Requests/Admin/DestroyProjectRequestTest.php
 */

use App\Http\Requests\Admin\DestroyProjectRequest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SubmitsFormRequests;

uses(RefreshDatabase::class, SubmitsFormRequests::class);

describe('DestroyProjectRequest::authorize', function () {
    // Expected: the super administrator may delete a project.
    it('lets the super administrator delete a project', function () {
        $result = $this->submitFormRequest(DestroyProjectRequest::class, ['confirm_deletion' => '1'], User::factory()->superAdmin()->create(), ['project' => Project::factory()->create()], 'DELETE');

        expect($result->authorized)->toBeTrue();
    });

    // Expected: the project's own manager is refused with 403.
    it('refuses the administrator responsible for the project', function () {
        $manager = User::factory()->admin()->create();

        $result = $this->submitFormRequest(DestroyProjectRequest::class, ['confirm_deletion' => '1'], $manager, ['project' => Project::factory()->managedBy($manager)->create()], 'DELETE');

        expect($result->authorized)->toBeFalse()
            ->and($result->status)->toBe(403);
    });
});

describe('DestroyProjectRequest::rules', function () {
    // Expected: a missing confirmation fails on "confirm_deletion".
    it('requires the confirmation box to be ticked', function () {
        $result = $this->submitFormRequest(DestroyProjectRequest::class, [], User::factory()->superAdmin()->create(), ['project' => Project::factory()->create()], 'DELETE');

        expect($result->errors)->toHaveKey('confirm_deletion');
    });

    // Expected: a ticked box passes.
    it('passes once the box is ticked', function () {
        $result = $this->submitFormRequest(DestroyProjectRequest::class, ['confirm_deletion' => '1'], User::factory()->superAdmin()->create(), ['project' => Project::factory()->create()], 'DELETE');

        expect($result->passed())->toBeTrue();
    });
});

describe('DestroyProjectRequest::messages', function () {
    // Expected: the message "Tick the box to confirm that you want to delete this project."
    it('explains what to do when the box is not ticked', function () {
        $result = $this->submitFormRequest(DestroyProjectRequest::class, ['confirm_deletion' => '0'], User::factory()->superAdmin()->create(), ['project' => Project::factory()->create()], 'DELETE');

        expect($result->error('confirm_deletion'))->toBe('Tick the box to confirm that you want to delete this project.');
    });

    // Expected: every custom message belongs to a field that has a rule.
    it('only has messages for fields that are validated', function () {
        $request = new DestroyProjectRequest;

        foreach (array_keys($request->messages()) as $key) {
            expect($request->rules())->toHaveKey(explode('.', $key)[0]);
        }
    });
});
