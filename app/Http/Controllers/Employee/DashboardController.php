<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Temporary welcome page for employees until the employee panel is built.
     */
    public function __invoke(Request $request): View
    {
        return view('employee.dashboard', [
            'user' => $request->user(),
        ]);
    }
}
