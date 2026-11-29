<?php

use App\Http\Controllers\SuperAdmin\AccountSecurityController;
use App\Http\Controllers\SuperAdmin\ActivityLogController;
use App\Http\Controllers\SuperAdmin\AdministratorController;
use App\Http\Controllers\SuperAdmin\AdministratorPasswordController;
use App\Http\Controllers\SuperAdmin\AdministratorStatusController;
use App\Http\Controllers\SuperAdmin\BackupController;
use App\Http\Controllers\SuperAdmin\CompanyLogoController;
use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\SuperAdmin\DesignationController;
use App\Http\Controllers\SuperAdmin\EmployeeController;
use App\Http\Controllers\SuperAdmin\EmployeeStatusController;
use App\Http\Controllers\SuperAdmin\EmployeeTransferController;
use App\Http\Controllers\SuperAdmin\FinanceController;
use App\Http\Controllers\SuperAdmin\MailSettingsController;
use App\Http\Controllers\SuperAdmin\NotificationController;
use App\Http\Controllers\SuperAdmin\PermissionController;
use App\Http\Controllers\SuperAdmin\ProjectController;
use App\Http\Controllers\SuperAdmin\ProjectOversightController;
use App\Http\Controllers\SuperAdmin\ReportController;
use App\Http\Controllers\SuperAdmin\SecurityController;
use App\Http\Controllers\SuperAdmin\SettingsController;
use App\Http\Controllers\SuperAdmin\TaskController;
use App\Http\Controllers\SuperAdmin\TransactionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Super Admin panel
|--------------------------------------------------------------------------
| Loaded from routes/web.php inside its `auth` group. Only active, unblocked
| super administrators get in: the `role` middleware refuses every other
| role with 403, and each controller authorizes again through a gate or
| policy. There is no registration route: Super Admin accounts are only
| created on the command line.
|
| `super-admin.confirm` (App\Http\Middleware\ConfirmRecentPassword) guards
| the most sensitive operations: the password must have been confirmed in
| the last 15 minutes.
*/
Route::prefix('super-admin')->name('super-admin.')->middleware(['role:super_admin', 'password.changed', 'can:access-super-admin-panel'])->group(function () {
    Route::redirect('/', '/super-admin/dashboard')->name('home');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read', [NotificationController::class, 'markAllRead'])->name('notifications.read');

    // Administrator accounts.
    Route::get('/admins', [AdministratorController::class, 'index'])->name('admins.index');
    Route::get('/admins/create', [AdministratorController::class, 'create'])->name('admins.create');
    Route::post('/admins', [AdministratorController::class, 'store'])->name('admins.store');
    Route::get('/admins/{administrator}', [AdministratorController::class, 'show'])->name('admins.show');
    Route::get('/admins/{administrator}/edit', [AdministratorController::class, 'edit'])->name('admins.edit');
    Route::put('/admins/{administrator}', [AdministratorController::class, 'update'])->name('admins.update');
    Route::patch('/admins/{administrator}/status', AdministratorStatusController::class)->name('admins.status');
    Route::put('/admins/{administrator}/password', AdministratorPasswordController::class)->middleware('super-admin.confirm')->name('admins.password');
    Route::delete('/admins/{administrator}', [AdministratorController::class, 'destroy'])->middleware('super-admin.confirm')->name('admins.destroy');

    // Designations: the job titles offered in the employee forms (shared with the admin panel's page).
    Route::resource('designations', DesignationController::class)->except('show');

    // Employees: hire, edit (override), transfer, (de)activate, remove.
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');
    Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::patch('/employees/{employee}/status', EmployeeStatusController::class)->name('employees.status');
    Route::put('/employees/{employee}/transfer', EmployeeTransferController::class)->name('employees.transfer');
    Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');

    // Role & permission management.
    Route::get('/permissions', [PermissionController::class, 'edit'])->name('permissions.edit');
    Route::put('/permissions', [PermissionController::class, 'update'])->middleware('super-admin.confirm')->name('permissions.update');

    // Projects and tasks across the company.
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::post('/projects/{project}/approval', [ProjectOversightController::class, 'approve'])->name('projects.approve');
    Route::put('/projects/{project}/manager', [ProjectOversightController::class, 'reassign'])->name('projects.reassign');
    Route::put('/projects/{project}/override', [ProjectOversightController::class, 'override'])->name('projects.override');
    Route::post('/projects/{project}/closure', [ProjectOversightController::class, 'close'])->name('projects.close');
    Route::get('/tasks', TaskController::class)->name('tasks.index');

    // Finance.
    Route::get('/finance', FinanceController::class)->name('finance.index');
    Route::get('/finance/transactions', [TransactionController::class, 'index'])->name('finance.transactions.index');
    Route::get('/finance/transactions/create', [TransactionController::class, 'create'])->name('finance.transactions.create');
    Route::post('/finance/transactions', [TransactionController::class, 'store'])->name('finance.transactions.store');
    Route::delete('/finance/transactions/{transaction}', [TransactionController::class, 'destroy'])->name('finance.transactions.destroy');

    // Audit log.
    Route::get('/activity', [ActivityLogController::class, 'index'])->name('activity.index');
    Route::get('/activity/{activityLog}', [ActivityLogController::class, 'show'])->name('activity.show');

    // Reports and exports.
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/{report}/export', [ReportController::class, 'export'])->middleware('throttle:report-exports')->name('reports.export');

    // Security centre.
    Route::get('/security', [SecurityController::class, 'index'])->name('security.index');
    Route::put('/security/rules', [SecurityController::class, 'updateRules'])->middleware('super-admin.confirm')->name('security.rules');
    Route::post('/security/accounts/{account}/block', [AccountSecurityController::class, 'block'])->name('security.block');
    Route::delete('/security/accounts/{account}/block', [AccountSecurityController::class, 'unblock'])->name('security.unblock');
    Route::post('/security/accounts/{account}/logout', [AccountSecurityController::class, 'logout'])->name('security.logout');

    // System settings.
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings/company', [SettingsController::class, 'updateCompany'])->name('settings.company');
    Route::put('/settings/notifications', [SettingsController::class, 'updateNotifications'])->name('settings.notifications');
    Route::get('/settings/logo', [CompanyLogoController::class, 'show'])->name('settings.logo.show');
    Route::post('/settings/logo', [CompanyLogoController::class, 'store'])->name('settings.logo.store');
    Route::delete('/settings/logo', [CompanyLogoController::class, 'destroy'])->name('settings.logo.destroy');
    Route::put('/settings/mail', [MailSettingsController::class, 'update'])->middleware('super-admin.confirm')->name('settings.mail');
    Route::post('/settings/mail/test', [MailSettingsController::class, 'test'])->middleware(['super-admin.confirm', 'throttle:mail-tests'])->name('settings.mail.test');

    // Backup and restore: every page and action needs a fresh password confirmation.
    Route::middleware('super-admin.confirm')->group(function () {
        Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('/backups', [BackupController::class, 'store'])->middleware('throttle:backups')->name('backups.store');
        Route::post('/backups/upload', [BackupController::class, 'upload'])->middleware('throttle:backups')->name('backups.upload');
        Route::get('/backups/{backup}/download', [BackupController::class, 'download'])->name('backups.download');
        Route::post('/backups/{backup}/restore', [BackupController::class, 'restore'])->name('backups.restore');
        Route::delete('/backups/{backup}', [BackupController::class, 'destroy'])->name('backups.destroy');
    });
});
