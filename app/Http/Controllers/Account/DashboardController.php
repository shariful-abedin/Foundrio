<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * The signed-in user's account overview.
     */
    public function __invoke(Request $request): View
    {
        return view('account.dashboard', [
            'user' => $request->user(),
        ]);
    }
}
