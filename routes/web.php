<?php

use App\Http\Controllers\Account\DashboardController as AccountDashboardController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Employee\DashboardController as EmployeeDashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectInquiryController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/projects/{slug}', [ProjectController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('projects.show');

Route::get('/team', TeamController::class)->name('team');
Route::get('/contact', ContactController::class)->name('contact');

Route::get('/start-a-project', [ProjectInquiryController::class, 'create'])->name('project-inquiry.create');
Route::post('/start-a-project', [ProjectInquiryController::class, 'store'])->middleware('throttle:inquiries')->name('project-inquiry.store');

/*
| Sign-in, sign-out, password reset and two-factor endpoints are registered
| by Fortify (config/fortify.php, App\Providers\FortifyServiceProvider).
| Each role's area prefix must match UserRole::areaPath().
*/
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/user/password', ChangePasswordController::class)->name('password.change');

    Route::prefix('admin')->name('admin.')->middleware(['role:admin', 'password.changed'])->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
    });

    Route::prefix('employee')->name('employee.')->middleware(['role:employee', 'password.changed'])->group(function () {
        Route::get('/', EmployeeDashboardController::class)->name('dashboard');
    });

    Route::prefix('account')->name('account.')->middleware(['role:user', 'password.changed'])->group(function () {
        Route::get('/', AccountDashboardController::class)->name('dashboard');
    });
});
