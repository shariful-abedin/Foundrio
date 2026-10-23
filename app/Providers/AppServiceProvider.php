<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\EmployeeProfile;
use App\Models\Inquiry;
use App\Models\Project;
use App\Models\ProjectImage;
use App\Models\Service;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Models\WebsiteContent;
use App\Support\FoundrioData;
use App\Support\ImageManifest;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ImageManifest::class);

        $this->app->singleton(FoundrioData::class, fn (): FoundrioData => new FoundrioData(
            resource_path('data/foundrio.json'),
            resource_path('data/future-projects.json'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $isProduction = $this->app->isProduction();

        // Surface N+1 queries, unfillable attributes and missing columns as
        // exceptions during development instead of silently degrading.
        Model::shouldBeStrict(! $isProduction);

        DB::prohibitDestructiveCommands($isProduction);

        if ($isProduction) {
            URL::forceHttps();

            // Never send the session cookie over plain HTTP in production,
            // whatever SESSION_SECURE_COOKIE says.
            config(['session.secure' => true]);
        }

        // Store short aliases instead of class names in polymorphic columns.
        Relation::enforceMorphMap([
            'user' => User::class,
            'employee_profile' => EmployeeProfile::class,
            'task' => Task::class,
            'task_submission' => TaskSubmission::class,
            'task_attachment' => TaskAttachment::class,
            'task_comment' => TaskComment::class,
            'project' => Project::class,
            'project_image' => ProjectImage::class,
            'service' => Service::class,
            'inquiry' => Inquiry::class,
            'website_content' => WebsiteContent::class,
            'activity_log' => ActivityLog::class,
        ]);

        Password::defaults(function () use ($isProduction): Password {
            $rule = Password::min(12)->max(128)->letters()->mixedCase()->numbers()->symbols();

            return $isProduction ? $rule->uncompromised() : $rule;
        });

        Paginator::defaultView('components.pagination');

        $this->configureGates();
        $this->configureRateLimiting();
    }

    private function configureGates(): void
    {
        Gate::define('access-admin-panel', fn (User $user): bool => $user->isAdmin() && $user->is_active);
        Gate::define('access-employee-panel', fn (User $user): bool => $user->isEmployee() && $user->is_active);
        Gate::define('manage-website-content', fn (User $user): bool => $user->isAdmin());
        Gate::define('view-reports', fn (User $user): bool => $user->isAdmin());
        Gate::define('view-audit-log', fn (User $user): bool => $user->isAdmin());
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('inquiries', fn (Request $request): array => [
            Limit::perMinute(3)->by('inquiry-minute|'.$request->ip()),
            Limit::perHour(10)->by('inquiry-hour|'.$request->ip()),
        ]);

        RateLimiter::for('uploads', fn (Request $request): Limit => Limit::perMinute(20)->by('uploads|'.($request->user()?->id ?: $request->ip())));

        RateLimiter::for('comments', fn (Request $request): Limit => Limit::perMinute(15)->by('comments|'.($request->user()?->id ?: $request->ip())));
    }
}
