<?php

use App\Models\FinancialTransaction;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders the dashboard', function () {
    $admin = User::factory()->admin()->create();
    Project::factory()->count(3)->create(['manager_id' => $admin->id]);
    FinancialTransaction::factory()->count(5)->create();
    $response = $this->actingAs(User::factory()->superAdmin()->create())->get('/super-admin/dashboard');
    $response->assertOk();
});
