<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * Show the public corporate homepage.
     */
    public function __invoke(): View
    {
        return view('home.index', [
            'page' => config('homepage'),
        ]);
    }
}
