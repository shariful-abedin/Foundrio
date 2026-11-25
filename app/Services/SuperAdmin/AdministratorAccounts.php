<?php

namespace App\Services\SuperAdmin;

use App\Enums\AuditEvent;
use App\Enums\UserRole;
use App\Models\EmployeeProfile;
use App\Models\Project;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Auth\AuthenticationProxy;
use Illuminate\Support\Facades\DB;

/**
 * Administrator accounts as managed in the Super Admin panel. Only accounts
 * with the Administrator role are ever passed in (route binding), so a Super
 * Admin account can never be changed, disabled, reset or deleted here.
 * Every change is written to the audit log.
 *
 * Callers authorize the actor and validate the input first.
 */
class AdministratorAccounts
{
    public function __construct(
        private ActivityLogger $logger,
        private AccountSecurity $security,
        private AuthenticationProxy $authentication,
    ) {}

    /**
     * Create an active administrator with a temporary password they must
     * replace at first sign-in.
     *
     * @param  array{name: string, email: string, password: string}  $account
     */
    public function create(User $actor, array $account): User
    {
        $administrator = new User($account);
        $administrator->role = UserRole::Admin;
        $administrator->is_active = true;
        $administrator->password_changed_at = null;
        $administrator->save();

        $this->logger->log(AuditEvent::AdminCreated, "Created administrator account for {$administrator->name}", $administrator, ['email' => $administrator->email], $actor);

        return $administrator;
    }

    /**
     * @param  array{name: string, email: string}  $account
     */
    public function update(User $actor, User $administrator, array $account): void
    {
        $administrator->fill($account);
        $changes = $this->changes($administrator, ['name', 'email']);
        $administrator->save();

        if ($changes !== []) {
            $this->logger->log(AuditEvent::AdminUpdated, "Updated administrator account of {$administrator->name}", $administrator, ['changes' => $changes], $actor);
        }
    }

    /**
     * Enable or disable the account. A disabled administrator is signed out
     * on their next request and cannot sign in. Returns whether it changed.
     */
    public function setActive(User $actor, User $administrator, bool $isActive): bool
    {
        if ($administrator->is_active === $isActive) {
            return false;
        }

        $administrator->is_active = $isActive;
        $administrator->save();

        $this->logger->log(
            $isActive ? AuditEvent::AdminActivated : AuditEvent::AdminDeactivated,
            ($isActive ? 'Enabled' : 'Disabled')." administrator account of {$administrator->name}",
            $administrator,
            actor: $actor,
        );

        return true;
    }

    /**
     * Give the administrator a temporary password they must replace at
     * their next sign-in, sign them out everywhere and lift any sign-in
     * lockout on their address.
     */
    public function resetPassword(User $actor, User $administrator, string $temporaryPassword): void
    {
        $administrator->forceFill([
            'password' => $temporaryPassword,
            'password_changed_at' => null,
        ]);

        $this->security->endSessions($administrator);
        $this->authentication->clearFailedAttempts($administrator->email);

        $this->logger->log(AuditEvent::AdminPasswordReset, "Reset the password of administrator {$administrator->name}", $administrator, actor: $actor);
    }

    /**
     * Delete (soft delete) the account. Their employees and projects move to
     * the successor, or are left without an administrator when there is
     * none, so no work is lost. Returns how many records moved.
     *
     * @return array{employees: int, projects: int}
     */
    public function delete(User $actor, User $administrator, ?User $successor): array
    {
        $moved = DB::transaction(function () use ($administrator, $successor): array {
            $employees = EmployeeProfile::query()->where('managed_by', $administrator->id)->update(['managed_by' => $successor?->id]);
            $projects = Project::withTrashed()->where('manager_id', $administrator->id)->update(['manager_id' => $successor?->id]);

            $this->security->endSessions($administrator);
            $administrator->delete();

            return ['employees' => $employees, 'projects' => $projects];
        });

        $this->logger->log(AuditEvent::AdminDeleted, "Deleted administrator account of {$administrator->name}", $administrator, [
            'email' => $administrator->email,
            'successor' => $successor?->name,
            'employees_moved' => $moved['employees'],
            'projects_moved' => $moved['projects'],
        ], $actor);

        return $moved;
    }

    /**
     * @param  list<string>  $attributes
     * @return array<string, array{from: mixed, to: mixed}>
     */
    private function changes(User $user, array $attributes): array
    {
        $changes = [];

        foreach ($attributes as $attribute) {
            if ($user->isDirty($attribute)) {
                $changes[$attribute] = ['from' => $user->getOriginal($attribute), 'to' => $user->getAttribute($attribute)];
            }
        }

        return $changes;
    }
}
