<?php

/*
 * Tests for App\Models\ProjectImage: the public URL of a gallery image and the project
 * it belongs to (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Models/ProjectImageTest.php
 */

use App\Models\Project;
use App\Models\ProjectImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

describe('ProjectImage::url', function () {
    // Expected: the public-disk URL of the image, ending in
    // "/storage/projects/banani/lobby.jpg".
    it('gives the public URL of the stored image', function () {
        Storage::fake('public');
        $image = new ProjectImage(['path' => 'projects/banani/lobby.jpg', 'alt_text' => 'Lobby']);

        expect($image->url())
            ->toBe(Storage::disk('public')->url('projects/banani/lobby.jpg'))
            ->toEndWith('/storage/projects/banani/lobby.jpg');
    });

    // Expected: two images of the same project get two different URLs, each ending in
    // its own file name.
    it('builds each image\'s URL from its own path', function () {
        Storage::fake('public');
        $project = Project::factory()->create();
        $front = $project->images()->create(['path' => 'projects/p/front.jpg', 'alt_text' => 'Front']);
        $rear = $project->images()->create(['path' => 'projects/p/rear.jpg', 'alt_text' => 'Rear']);

        expect($front->url())->toEndWith('/front.jpg')
            ->and($rear->url())->toEndWith('/rear.jpg')
            ->and($front->url())->not->toBe($rear->url());
    });
});

describe('ProjectImage::project', function () {
    // Expected: the project the image was added to.
    it('returns the project the image belongs to', function () {
        $project = Project::factory()->create();
        $image = $project->images()->create(['path' => 'projects/p/a.jpg', 'alt_text' => 'A']);

        expect(ProjectImage::query()->findOrFail($image->id)->project->is($project))->toBeTrue();
    });

    // Expected: null once the project has been deleted, because this relationship does
    // not include deleted projects.
    it('does not return a deleted project', function () {
        $project = Project::factory()->create();
        $image = $project->images()->create(['path' => 'projects/p/a.jpg', 'alt_text' => 'A']);
        $project->delete();

        expect(ProjectImage::query()->findOrFail($image->id)->project)->toBeNull();
    });
});
