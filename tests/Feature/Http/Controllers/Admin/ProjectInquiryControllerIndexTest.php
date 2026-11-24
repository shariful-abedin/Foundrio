<?php

/*
 * Tests for App\Http\Controllers\Admin\ProjectInquiryController::index: how the
 * project inquiry list treats the search box and what it offers in its filters
 * (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Admin/ProjectInquiryControllerIndexTest.php
 */

use App\Enums\InquiryProjectType;
use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('ProjectInquiryController::index', function () {
    // Expected: "   ayesha   " is trimmed to "ayesha", which is what the page keeps,
    // and it still finds Ayesha's inquiry only.
    it('trims spaces around the search term', function () {
        Inquiry::factory()->create(['name' => 'Ayesha Rahman', 'subject' => 'Riverside office tower']);
        Inquiry::factory()->create(['name' => 'Karim Hossain', 'subject' => 'Lakeside villa']);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.inquiries.index', ['search' => '   ayesha   ']))
            ->assertOk()
            ->assertViewHas('search', 'ayesha')
            ->assertViewHas('inquiries', fn ($page): bool => $page->pluck('subject')->all() === ['Riverside office tower']);
    });

    // Expected: a 101-character search is ignored (the search is empty and both inquiries
    // are listed) instead of being run.
    it('ignores a search longer than one hundred characters', function () {
        Inquiry::factory()->count(2)->create();

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.inquiries.index', ['search' => str_repeat('a', 101)]))
            ->assertOk()
            ->assertViewHas('search', '')
            ->assertViewHas('inquiries', fn ($page): bool => $page->total() === 2);
    });

    // Expected: a super administrator can open the list too, and the filters offer every
    // inquiry status and project type (4 statuses, 7 project types).
    it('opens to super administrators and offers every status and project type as a filter', function () {
        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.inquiries.index'))
            ->assertOk()
            ->assertViewHas('statuses', InquiryStatus::options())
            ->assertViewHas('projectTypes', InquiryProjectType::options())
            ->assertViewHas('statuses', fn (array $statuses): bool => count($statuses) === 4)
            ->assertViewHas('projectTypes', fn (array $types): bool => count($types) === 7);
    });
});
