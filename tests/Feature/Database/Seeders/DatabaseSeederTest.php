<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds the demo account in the local environment', function () {
    app()['env'] = 'local';

    $this->seed();

    expect(User::query()->where('email', 'test@example.com')->exists())->toBeTrue();
});

it('does not seed the demo account with its known password outside the local environment', function (string $environment) {
    app()['env'] = $environment;

    $this->artisan('db:seed', ['--force' => true])
        ->expectsOutputToContain('Skipped the demo account')
        ->assertSuccessful();

    $this->assertDatabaseCount('users', 0);
})->with(['production', 'staging']);
