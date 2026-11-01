<?php

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lets only administrators see and manage inquiries', function (User $user, bool $allowed) {
    $inquiry = Inquiry::factory()->create();

    expect($user->can('viewAny', Inquiry::class))->toBe($allowed)
        ->and($user->can('view', $inquiry))->toBe($allowed)
        ->and($user->can('update', $inquiry))->toBe($allowed)
        ->and($user->can('delete', $inquiry))->toBe($allowed);
})->with([
    'administrator' => [fn () => User::factory()->admin()->create(), true],
    'employee' => [fn () => User::factory()->employee()->create(), false],
    'user' => [fn () => User::factory()->create(), false],
]);
