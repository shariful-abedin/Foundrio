<?php

namespace App\Providers;

use App\Models\Project;
use App\Models\RolePermission;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\ProjectAwaitingApproval;
use App\Services\PermissionRegistry;
use App\Services\SuperAdminNotifier;
use App\Services\SystemSettings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Wiring for the Super Admin panel (routes/super-admin.php): its services,
 * gates and route bindings, the email server a Super Admin can configure,
 * and the notifications Super Admins receive. Kept apart from the providers
 * of the public site and the admin and employee panels.
 */
class SuperAdminServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PermissionRegistry::class);
        $this->app->singleton(SystemSettings::class);

        // The SMTP server stored in System Settings replaces the .env mailer
        // once a Super Admin switches it on. Applied when mail is first used,
        // so pages that send nothing never read the settings. The test suite
        // always keeps its in-memory mailer.
        $this->app->afterResolving('mail.manager', function (): void {
            if (! $this->app->runningUnitTests()) {
                $this->app->make(SystemSettings::class)->applyMailConfiguration();
            }
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureGates();
        $this->configureRouteBindings();
        $this->configureRateLimiting();
        $this->configureModelHooks();
    }

    /**
     * Expensive or outward-facing operations are limited per Super Admin.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('report-exports', fn (Request $request): Limit => Limit::perMinute(10)->by('report-exports|'.$request->user()?->id));
        RateLimiter::for('backups', fn (Request $request): Limit => Limit::perMinute(3)->by('backups|'.$request->user()?->id));
        RateLimiter::for('mail-tests', fn (Request $request): Limit => Limit::perMinute(3)->by('mail-tests|'.$request->user()?->id));
    }

    private function configureGates(): void
    {
        // Every Super Admin page and action requires an active, unblocked Super Admin.
        $isSuperAdmin = fn (User $user): bool => $user->isSuperAdmin() && $user->is_active && ! $user->isBlocked();

        Gate::define('access-super-admin-panel', $isSuperAdmin);
        Gate::define('manage-permissions', $isSuperAdmin);
        Gate::define('manage-system-settings', $isSuperAdmin);
        Gate::define('manage-security', $isSuperAdmin);
        Gate::define('manage-backups', $isSuperAdmin);
        Gate::define('export-reports', $isSuperAdmin);
    }

    /**
     * `{account}` is any staff account (for security controls); a backup is
     * addressed by its generated file name, never by a path.
     */
    private function configureRouteBindings(): void
    {
        Route::pattern('account', '[0-9]+');
        Route::pattern('activityLog', '[0-9]+');
        Route::pattern('backup', 'foundrio-backup-[0-9]{8}-[0-9]{6}-[a-z0-9]{6}\.fbk');

        Route::bind('account', fn (string $value): User => User::query()->staff()->findOrFail($value));
    }

    private function configureModelHooks(): void
    {
        // Cached permissions and settings are dropped as soon as they change.
        RolePermission::saved(fn () => $this->app->make(PermissionRegistry::class)->flush());
        RolePermission::deleted(fn () => $this->app->make(PermissionRegistry::class)->flush());
        SystemSetting::saved(fn () => $this->app->make(SystemSettings::class)->flush());
        SystemSetting::deleted(fn () => $this->app->make(SystemSettings::class)->flush());

        // A project a Super Admin creates needs no approval of their own.
        Project::creating(function (Project $project): void {
            $creator = Auth::user();

            if ($creator instanceof User && $creator->isSuperAdmin() && $project->approved_at === null && $project->created_by === $creator->id) {
                $project->approved_at = now();
                $project->approved_by = $creator->id;
            }
        });

        // A project an administrator creates waits for a Super Admin's approval.
        Project::created(function (Project $project): void {
            $creator = Auth::user();

            if ($creator instanceof User && $creator->isAdmin() && $project->created_by === $creator->id) {
                $this->app->make(SuperAdminNotifier::class)->notify(new ProjectAwaitingApproval($project, $creator), 'project_approvals');
            }
        });
    }
}
