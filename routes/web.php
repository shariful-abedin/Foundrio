<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdministratorController;
use App\Http\Controllers\Admin\AdministratorStatusController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DesignationController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\EmployeeStatusController;
use App\Http\Controllers\Admin\FinancialTransactionController;
use App\Http\Controllers\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Admin\ProjectInquiryController as AdminProjectInquiryController;
use App\Http\Controllers\Admin\ProjectInquiryStatusController;
use App\Http\Controllers\Admin\ProjectUpdateController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\TaskController as AdminTaskController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\BrandingLogoController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Employee\DashboardController as EmployeeDashboardController;
use App\Http\Controllers\Employee\TaskController as EmployeeTaskController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectInquiryController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\Workspace\MarkNotificationsReadController;
use App\Http\Controllers\Workspace\NotificationController;
use App\Http\Controllers\Workspace\ProfileController;
use App\Http\Controllers\Workspace\TaskAttachmentController;
use App\Http\Controllers\Workspace\TaskCommentController;
use App\Http\Controllers\Workspace\TaskStatusController;
use App\Http\Controllers\Workspace\TaskUpdateController;
use App\Http\Middleware\EndCurrentSession;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

Route::get('/', HomeController::class)->name('home');

Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/projects/{slug}', [ProjectController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('projects.show');

Route::get('/team', TeamController::class)->name('team');
Route::get('/contact', ContactController::class)->name('contact');

// The company logo the Super Admin uploads (Settings), for every page and the browser tab.
Route::get('/branding/logo.png', BrandingLogoController::class)->name('branding.logo');

Route::get('/start-a-project', [ProjectInquiryController::class, 'create'])->name('project-inquiry.create');
Route::post('/start-a-project', [ProjectInquiryController::class, 'store'])->middleware('throttle:inquiries')->name('project-inquiry.store');

/*
| Forgot-password confirms the email address with an emailed 6-digit code
| (App\Services\Auth\VerificationService) before a new password can be chosen.
*/
Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'store'])->name('password.email');
    Route::get('/forgot-password/verify', [PasswordResetController::class, 'showVerificationForm'])->name('password.verify');
    Route::post('/forgot-password/verify', [PasswordResetController::class, 'verify'])->name('password.verify.store');
    Route::post('/forgot-password/verify/resend', [PasswordResetController::class, 'resend'])->name('password.verify.resend');
    Route::get('/reset-password', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

/*
| Sign-in, sign-out, password change and two-factor endpoints are registered
| by Fortify (config/fortify.php, App\Providers\FortifyServiceProvider).
| Sign-in goes through App\Services\Auth\AuthenticationProxy.
| Each role's area prefix must match UserRole::areaPath().
|
| Only staff have accounts: super administrators, administrators and
| employees. They all sign in at /admin/login, which posts to Fortify's
| session controller (credential checks, throttling, two-factor step and
| session handling); LoginResponse then sends each role to its own dashboard.
| Fortify's own /login page simply forwards to /admin/login.
|
| /admin always opens the sign-in page, even for someone already signed in.
| Signing in there first signs out whoever was signed in (EndCurrentSession).
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/login')->name('home');
    Route::view('/login', 'admin.login')->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware(['throttle:login', EndCurrentSession::class])->name('login.store');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/user/password', ChangePasswordController::class)->name('password.change');

    /*
    | Admin panel: super administrators and administrators. Controllers and
    | policies narrow what an administrator sees to their own employees,
    | projects and tasks.
    */
    Route::prefix('admin')->name('admin.')->middleware(['role:super_admin,admin', 'password.changed'])->group(function () {
        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');

        Route::resource('employees', EmployeeController::class)->except('destroy');
        Route::resource('designations', DesignationController::class)->except('show');
        Route::patch('/employees/{employee}/status', EmployeeStatusController::class)->name('employees.status');
        Route::resource('projects', AdminProjectController::class)->except('destroy');
        Route::post('/projects/{project}/updates', ProjectUpdateController::class)->name('projects.updates.store');
        Route::resource('tasks', AdminTaskController::class);
        Route::get('/reports', ReportController::class)->name('reports.index');

        // Project inquiries from the "Start a project" form.
        Route::get('/inquiries', [AdminProjectInquiryController::class, 'index'])->name('inquiries.index');
        Route::get('/inquiries/{projectInquiry}', [AdminProjectInquiryController::class, 'show'])->whereNumber('projectInquiry')->name('inquiries.show');
        Route::patch('/inquiries/{projectInquiry}/status', ProjectInquiryStatusController::class)->whereNumber('projectInquiry')->name('inquiries.status');
        Route::delete('/inquiries/{projectInquiry}', [AdminProjectInquiryController::class, 'destroy'])->whereNumber('projectInquiry')->name('inquiries.destroy');

        // Super administrator only: deleting employees, administrator accounts, finances and the audit log.
        Route::middleware('role:super_admin')->group(function () {
            Route::resource('employees', EmployeeController::class)->only('destroy');

            Route::resource('admins', AdministratorController::class)->except('destroy')->parameters(['admins' => 'administrator']);
            Route::patch('/admins/{administrator}/status', AdministratorStatusController::class)->name('admins.status');

            Route::resource('projects', AdminProjectController::class)->only('destroy');

            Route::resource('finance', FinancialTransactionController::class)->only(['index', 'create', 'store', 'destroy'])->parameters(['finance' => 'transaction']);
            Route::get('/activity', ActivityLogController::class)->name('activity.index');
        });
    });

    Route::prefix('employee')->name('employee.')->middleware(['role:employee', 'password.changed'])->group(function () {
        Route::redirect('/', '/employee/dashboard')->name('home');
        Route::get('/dashboard', EmployeeDashboardController::class)->name('dashboard');
        Route::get('/tasks', [EmployeeTaskController::class, 'index'])->name('tasks.index');
        Route::get('/tasks/{task}', [EmployeeTaskController::class, 'show'])->name('tasks.show');
    });

    /*
    | Pages every staff role shares. The prefix must match
    | UserRole::SHARED_WORKSPACE_PATH. Task actions are authorized per task
    | by App\Policies\TaskPolicy.
    */
    Route::prefix('workspace')->name('workspace.')->middleware(['role:super_admin,admin,employee', 'password.changed'])->group(function () {
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read', MarkNotificationsReadController::class)->name('notifications.read');
        Route::get('/notifications/{notification}', [NotificationController::class, 'show'])->whereUuid('notification')->name('notifications.show');

        Route::patch('/tasks/{task}/status', TaskStatusController::class)->name('tasks.status');
        Route::post('/tasks/{task}/comments', TaskCommentController::class)->middleware('throttle:comments')->name('tasks.comments.store');
        Route::post('/tasks/{task}/updates', TaskUpdateController::class)->middleware('throttle:uploads')->name('tasks.updates.store');
        Route::get('/files/{attachment}', TaskAttachmentController::class)->name('files.show');
    });

    // Super Admin panel: its own routes, controllers and views.
    require __DIR__.'/super-admin.php';
});
