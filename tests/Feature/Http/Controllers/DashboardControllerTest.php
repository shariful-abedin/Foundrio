<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects the signed-in user to the area of their role', function (User $user, string $home) {
    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertRedirect(route($home));
})->with([
    'super administrator' => [fn () => User::factory()->superAdmin()->create(), 'super-admin.dashboard'],
    'administrator' => [fn () => User::factory()->admin()->create(), 'admin.dashboard'],
    'employee' => [fn () => User::factory()->employee()->create(), 'employee.dashboard'],
]);
