<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('returns 429 after ten verification code attempts from one IP', function () {
    foreach (range(1, 10) as $attempt) {
        $this->post(route('password.verify.store'), ['code' => '000000']);
    }

    $response = $this->post(route('password.verify.store'), ['code' => '000000']);

    $response->assertTooManyRequests();
});

it('returns 429 after ten password confirmation attempts from one IP', function () {
    $user = User::factory()->create();

    foreach (range(1, 10) as $attempt) {
        $this->actingAs($user)->post(route('password.confirm.store'), ['password' => 'wrong-password']);
    }

    $response = $this->actingAs($user)->post(route('password.confirm.store'), ['password' => 'password']);

    $response->assertTooManyRequests();
});

it('returns 429 after ten password change attempts from one IP', function () {
    $user = User::factory()->create();
    $payload = [
        'current_password' => 'wrong-password',
        'password' => 'N3w-Secure-Passw0rd!',
        'password_confirmation' => 'N3w-Secure-Passw0rd!',
    ];

    foreach (range(1, 10) as $attempt) {
        $this->actingAs($user)->put(route('user-password.update'), $payload);
    }

    $response = $this->actingAs($user)->put(route('user-password.update'), [...$payload, 'current_password' => 'password']);

    $response->assertTooManyRequests();
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});
