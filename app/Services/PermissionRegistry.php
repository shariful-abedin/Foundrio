<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Answers whether a role may use a permission, and stores the Super Admin's
 * changes. Overrides are read once per request; a saved or deleted override
 * clears the cache (see AppServiceProvider), so a change applies at once.
 *
 * Fails closed: a permission is only granted to the role it belongs to, and
 * super administrators are never restricted.
 */
class PermissionRegistry
{
    /**
     * @var array<string, array<string, bool>>|null role => permission => granted
     */
    private ?array $overrides = null;

    private ?Request $loadedFor = null;

    public function __construct(private ActivityLogger $logger) {}

    public function allows(User $user, Permission $permission): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->role !== $permission->role()) {
            return false;
        }

        return $this->isGranted($user->role, $permission);
    }

    public function isGranted(UserRole $role, Permission $permission): bool
    {
        if ($permission->role() !== $role) {
            return false;
        }

        return $this->overrides()[$role->value][$permission->value] ?? $permission->grantedByDefault();
    }

    /**
     * Every manageable role with its permissions, for the permission matrix.
     *
     * @return array<string, array{role: UserRole, permissions: list<array{permission: Permission, granted: bool, is_default: bool}>}>
     */
    public function matrix(): array
    {
        $matrix = [];

        foreach (Permission::manageableRoles() as $role) {
            $matrix[$role->value] = [
                'role' => $role,
                'permissions' => array_map(fn (Permission $permission): array => [
                    'permission' => $permission,
                    'granted' => $granted = $this->isGranted($role, $permission),
                    'is_default' => $granted === $permission->grantedByDefault(),
                ], Permission::forRole($role)),
            ];
        }

        return $matrix;
    }

    /**
     * Store the granted permissions of every manageable role. Permissions
     * missing from `$granted` are revoked. Returns the changes, which are
     * also written to the audit log.
     *
     * @param  array<string, list<string>>  $granted  role value => granted permission values
     * @return list<array{role: string, permission: string, granted: bool}>
     */
    public function update(array $granted, User $actor): array
    {
        $changes = [];

        foreach (Permission::manageableRoles() as $role) {
            $grantedValues = $granted[$role->value] ?? [];

            foreach (Permission::forRole($role) as $permission) {
                $isGranted = in_array($permission->value, $grantedValues, true);

                if ($isGranted !== $this->isGranted($role, $permission)) {
                    $changes[] = ['role' => $role->value, 'permission' => $permission->value, 'granted' => $isGranted];
                }
            }
        }

        if ($changes === []) {
            return [];
        }

        DB::transaction(function () use ($changes, $actor): void {
            foreach ($changes as $change) {
                $permission = Permission::from($change['permission']);

                // A permission back at its default needs no override row.
                if ($change['granted'] === $permission->grantedByDefault()) {
                    RolePermission::query()->where('role', $change['role'])->where('permission', $change['permission'])->delete();

                    continue;
                }

                $override = RolePermission::query()->firstOrNew(['role' => $change['role'], 'permission' => $change['permission']]);
                $override->is_granted = $change['granted'];
                $override->updated_by = $actor->id;
                $override->save();
            }
        });

        $this->flush();

        $this->logger->log(
            AuditEvent::PermissionsUpdated,
            'Changed '.count($changes).' role '.str('permission')->plural(count($changes)),
            properties: ['changes' => $changes],
            actor: $actor,
        );

        return $changes;
    }

    /**
     * Forget the cached overrides so the next check reads the database.
     */
    public function flush(): void
    {
        $this->overrides = null;
        $this->loadedFor = null;
    }

    /**
     * @return array<string, array<string, bool>>
     */
    private function overrides(): array
    {
        $request = app('request');

        if ($this->overrides === null || $this->loadedFor !== $request) {
            $this->overrides = [];

            foreach (RolePermission::query()->get(['role', 'permission', 'is_granted']) as $override) {
                $this->overrides[$override->role->value][$override->permission->value] = $override->is_granted;
            }

            $this->loadedFor = $request;
        }

        return $this->overrides;
    }
}
