<?php

/*
 * Tests for App\Models\Inquiry: who handled an inquiry and the unread and quote request
 * query scopes (Phase 2, Group 3).
 *
 * Run: php artisan test tests/Feature/Models/InquiryRelationsAndScopesTest.php
 */

use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Inquiry::handler', function () {
    // Expected: the administrator in handled_by; an inquiry nobody has handled gives null.
    it('returns the administrator handling the inquiry, or null', function () {
        $admin = User::factory()->admin()->create();
        $handled = Inquiry::factory()->create(['handled_by' => $admin->id]);
        $waiting = Inquiry::factory()->create(['handled_by' => null]);

        expect($handled->handler->is($admin))->toBeTrue()
            ->and($waiting->handler)->toBeNull();
    });

    // Expected: the handler is still returned after their account is deleted.
    it('still finds a handler whose account was deleted', function () {
        $admin = User::factory()->admin()->create(['name' => 'Former Inquiry Handler']);
        $inquiry = Inquiry::factory()->create(['handled_by' => $admin->id]);
        $admin->delete();

        expect($inquiry->fresh()->handler?->name)->toBe('Former Inquiry Handler');
    });
});

describe('Inquiry::unread (query scope)', function () {
    // Expected: only the inquiry with status New, not the Reviewed, In progress or
    // Completed ones.
    it('selects inquiries whose status is still New', function () {
        $new = Inquiry::factory()->status(InquiryStatus::New)->create();
        Inquiry::factory()->status(InquiryStatus::Reviewed)->create();
        Inquiry::factory()->status(InquiryStatus::InProgress)->create();
        Inquiry::factory()->status(InquiryStatus::Completed)->create();

        expect(Inquiry::query()->unread()->pluck('id')->all())->toBe([$new->id]);
    });

    // Expected: the scope goes by status only: a New inquiry that has been opened is still
    // selected, and a Reviewed inquiry that was never opened is not.
    it('goes by the New status, not by whether the inquiry was opened', function () {
        $openedButNew = Inquiry::factory()->status(InquiryStatus::New)->read()->create();
        Inquiry::factory()->status(InquiryStatus::Reviewed)->create(['read_at' => null]);

        expect(Inquiry::query()->unread()->pluck('id')->all())->toBe([$openedButNew->id]);
    });
});

describe('Inquiry::quoteRequests (query scope)', function () {
    // Expected: the two "Start a project" quote requests, not the contact message.
    it('selects project quote requests, not contact messages', function () {
        $quotes = Inquiry::factory()->count(2)->create();
        Inquiry::factory()->contactMessage()->create();

        expect(Inquiry::query()->quoteRequests()->orderBy('id')->pluck('id')->all())->toBe($quotes->pluck('id')->all());
    });

    // Expected: a deleted quote request is left out, and combined with unread() only the
    // New quote request remains.
    it('leaves out deleted quotes and combines with other scopes', function () {
        $newQuote = Inquiry::factory()->status(InquiryStatus::New)->create();
        Inquiry::factory()->status(InquiryStatus::Completed)->create();
        Inquiry::factory()->create()->delete();
        Inquiry::factory()->contactMessage()->status(InquiryStatus::New)->create();

        expect(Inquiry::query()->quoteRequests()->count())->toBe(2)
            ->and(Inquiry::query()->quoteRequests()->unread()->pluck('id')->all())->toBe([$newQuote->id]);
    });
});
