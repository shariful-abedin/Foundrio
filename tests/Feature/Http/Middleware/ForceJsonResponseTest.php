<?php

/*
 * Tests for App\Http\Middleware\ForceJsonResponse: making every API request answer in
 * JSON.
 *
 * Run: php artisan test tests/Feature/Http/Middleware/ForceJsonResponseTest.php
 */

use App\Http\Middleware\ForceJsonResponse;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

uses(RefreshDatabase::class);

describe('ForceJsonResponse::handle', function () {
    // Expected: the Accept header becomes "application/json" and the request expects
    // JSON.
    it('makes the request ask for JSON, replacing a browser Accept header', function () {
        $request = Request::create('/api/v1/tasks/1', 'GET', server: ['HTTP_ACCEPT' => 'text/html']);
        $seenAccept = null;
        $expectedJson = null;

        (new ForceJsonResponse)->handle($request, function (Request $request) use (&$seenAccept, &$expectedJson): Response {
            $seenAccept = $request->header('Accept');
            $expectedJson = $request->expectsJson();

            return new Response('next');
        });

        expect($seenAccept)->toBe('application/json')
            ->and($expectedJson)->toBeTrue();
    });

    // Expected: 401 Unauthorized with a JSON body containing "message".
    it('makes a guest API call get a JSON 401 instead of a redirect to the sign-in page', function () {
        $task = Task::factory()->create();

        $this->get(route('api.v1.tasks.show', $task), ['Accept' => 'text/html'])
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['message']);
    });
});
