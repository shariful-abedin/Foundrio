<?php

use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\EmployeeStatusController;
use App\Http\Controllers\Api\V1\TaskAssignmentController;
use App\Http\Controllers\Api\V1\TaskController;
use Illuminate\Support\Facades\Route;

/*
| JSON API for the admin panel, served under /api/v1. It uses the website's
| own session sign-in (POST /admin/login), so requests carry the session
| cookie, and every change also carries the CSRF token in an X-XSRF-TOKEN
| or X-CSRF-TOKEN header. Access follows the admin panel: super
| administrators and administrators only, with the policies narrowing an
| administrator to their own employees and tasks.
*/
Route::prefix('v1')->name('api.v1.')->middleware(['web', 'auth', 'role:super_admin,admin', 'password.changed'])->group(function () {
    Route::apiResource('employees', EmployeeController::class)->only(['store', 'show', 'update']);
    Route::patch('/employees/{employee}/status', EmployeeStatusController::class)->name('employees.status');

    Route::apiResource('tasks', TaskController::class)->except('index');
    Route::put('/tasks/{task}/assignment', [TaskAssignmentController::class, 'update'])->name('tasks.assignment.update');
    Route::delete('/tasks/{task}/assignees/{employee}', [TaskAssignmentController::class, 'destroy'])->name('tasks.assignees.destroy');
});
