<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // The demo account has a publicly known password, so it is only
        // created for local development. Create real accounts with
        // `php artisan user:create`.
        if (! app()->isLocal()) {
            $this->command?->warn('Skipped the demo account: it is only seeded in the local environment.');

            return;
        }

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }
}
