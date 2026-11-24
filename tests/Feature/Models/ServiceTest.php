<?php

/*
 * Tests for App\Models\Service: the image URL, who last edited a service and the
 * published and ordered query scopes (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Models/ServiceTest.php
 */

use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/**
 * Stores a service row. Service has no factory, and image_path and updated_by are
 * not mass assignable, so the attributes are force-filled.
 *
 * @param  array<string, mixed>  $attributes
 */
function serviceModelTestRecord(array $attributes = []): Service
{
    $title = $attributes['title'] ?? 'Service '.Str::random(6);

    $service = (new Service)->forceFill([
        'title' => $title,
        'slug' => Str::slug($title).'-'.Str::lower(Str::random(4)),
        'summary' => 'Summary of '.$title,
        'description' => 'Description of '.$title,
        ...$attributes,
    ]);
    $service->save();

    return $service;
}

describe('Service::imageUrl', function () {
    // Expected: the public-disk URL of the image, ending in "/storage/services/design.jpg".
    it('gives the public URL of the service image', function () {
        Storage::fake('public');
        $service = serviceModelTestRecord(['image_path' => 'services/design.jpg']);

        expect($service->imageUrl())
            ->toBe(Storage::disk('public')->url('services/design.jpg'))
            ->toEndWith('/storage/services/design.jpg');
    });

    // Expected: null when the service has no image (null or empty path).
    it('is null when the service has no image', function (?string $path) {
        Storage::fake('public');

        expect(serviceModelTestRecord(['image_path' => $path])->imageUrl())->toBeNull();
    })->with(['no path' => [null], 'empty path' => ['']]);
});

describe('Service::editor', function () {
    // Expected: the user in updated_by.
    it('returns the user who last edited the service', function () {
        $editor = User::factory()->superAdmin()->create();
        $service = serviceModelTestRecord(['updated_by' => $editor->id]);

        expect($service->editor->is($editor))->toBeTrue();
    });

    // Expected: a deleted editor is still returned; a service nobody edited gives null.
    it('still finds a deleted editor, and is null when nobody has edited it', function () {
        $editor = User::factory()->admin()->create();
        $service = serviceModelTestRecord(['updated_by' => $editor->id]);
        $editor->delete();

        expect($service->fresh()->editor?->id)->toBe($editor->id)
            ->and(serviceModelTestRecord(['updated_by' => null])->editor)->toBeNull();
    });
});

describe('Service::published (query scope)', function () {
    // Expected: only the published service is listed.
    it('includes only services published to the website', function () {
        $published = serviceModelTestRecord(['is_published' => true]);
        serviceModelTestRecord(['is_published' => false]);

        expect(Service::query()->published()->pluck('id')->all())->toBe([$published->id]);
    });

    // Expected: a deleted service is left out even though it is marked published.
    it('leaves out deleted services', function () {
        serviceModelTestRecord(['is_published' => true])->delete();

        expect(Service::query()->published()->count())->toBe(0);
    });
});

describe('Service::ordered (query scope)', function () {
    // Expected: services come back by sort_order 1, 2, 3, not in the order they were added.
    it('orders by the manual sort order', function () {
        $third = serviceModelTestRecord(['sort_order' => 3]);
        $first = serviceModelTestRecord(['sort_order' => 1]);
        $second = serviceModelTestRecord(['sort_order' => 2]);

        expect(Service::query()->ordered()->pluck('id')->all())->toBe([$first->id, $second->id, $third->id]);
    });

    // Expected: services with the same sort order keep the order they were added (lowest
    // id first).
    it('breaks ties by the order the services were added', function () {
        $first = serviceModelTestRecord(['sort_order' => 0]);
        $second = serviceModelTestRecord(['sort_order' => 0]);
        $third = serviceModelTestRecord(['sort_order' => 0]);

        expect(Service::query()->ordered()->pluck('id')->all())->toBe([$first->id, $second->id, $third->id]);
    });
});
