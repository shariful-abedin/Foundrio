<?php

/*
 * Tests for App\Models\WebsiteContent: who last edited a block of website copy
 * (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Models/WebsiteContentTest.php
 */

use App\Enums\ContentType;
use App\Models\User;
use App\Models\WebsiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('WebsiteContent::editor', function () {
    // Expected: the editor is the administrator stored in updated_by.
    it('is the administrator who last edited the copy', function () {
        $administrator = User::factory()->superAdmin()->create();

        $content = websiteContentEditedBy($administrator);

        expect($content->fresh()->editor->id)->toBe($administrator->id);
    });

    // Expected: the editor is still returned after their account is soft-deleted.
    it('still names the editor after their account has been deleted', function () {
        User::factory()->superAdmin()->create(['name' => 'Original Super Admin']);
        $administrator = User::factory()->superAdmin()->create();
        $content = websiteContentEditedBy($administrator);

        $administrator->delete();

        expect($content->fresh()->editor)->not->toBeNull()
            ->and($content->fresh()->editor->trashed())->toBeTrue();
    });

    // Expected: copy that nobody has edited yet (seeded text) has no editor (null).
    it('is empty for copy nobody has edited yet', function () {
        expect(websiteContentEditedBy(null)->fresh()->editor)->toBeNull();
    });
});

function websiteContentEditedBy(?User $editor): WebsiteContent
{
    $content = new WebsiteContent([
        'key' => 'home.hero.title.'.fake()->unique()->numberBetween(1, 100000),
        'group' => 'home',
        'label' => 'Hero title',
        'value' => 'Designing spaces that last',
        'type' => ContentType::Text,
        'sort_order' => 1,
    ]);
    $content->forceFill(['updated_by' => $editor?->id])->save();

    return $content;
}
