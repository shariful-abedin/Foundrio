<?php

/*
 * Tests for App\Http\Controllers\Admin\EmployeeController::managerOptions: the
 * list of administrators a super administrator can put in charge of an
 * employee. It is private, so it is tested through the employee edit form.
 *
 * Run: php artisan test tests/Feature/Http/Controllers/Admin/EmployeeControllerManagerOptionsTest.php
 */

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('EmployeeController::managerOptions (private, via the edit form)', function () {
    // Expected: the super administrator sees the active administrators sorted by name, without deactivated
    // administrators or super administrators.
    it('offers the super administrator the active administrators in alphabetical order', function () {
        $zara = User::factory()->admin()->create(['name' => 'Zara Khan']);
        $arif = User::factory()->admin()->create(['name' => 'Arif Hossain']);
        User::factory()->admin()->inactive()->create(['name' => 'Former Admin']);
        $superAdmin = User::factory()->superAdmin()->create(['name' => 'Boss']);

        $this->actingAs($superAdmin)->get(route('admin.employees.edit', User::factory()->managedBy($zara)->create()))
            ->assertOk()
            ->assertViewHas('managers', [$arif->id => 'Arif Hossain', $zara->id => 'Zara Khan']);
    });

    // Expected: an administrator editing their own employee gets no manager list at all.
    it('offers an administrator no manager choice', function () {
        $administrator = User::factory()->admin()->create();
        User::factory()->admin()->create();

        $this->actingAs($administrator)->get(route('admin.employees.edit', User::factory()->managedBy($administrator)->create()))
            ->assertOk()
            ->assertViewHas('managers', []);
    });
});
