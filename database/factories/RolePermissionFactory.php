<?php

namespace Database\Factories;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\RolePermission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RolePermission>
 */
class RolePermissionFactory extends Factory
{
    /**
     * Define the model's default state: a revoked administrator permission.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role' => UserRole::Admin,
            'permission' => Permission::EmployeesCreate,
            'is_granted' => false,
        ];
    }

    /**
     * Revoke the given permission from the role it applies to.
     */
    public function revoked(Permission $permission): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => $permission->role(),
            'permission' => $permission,
            'is_granted' => false,
        ]);
    }
}
