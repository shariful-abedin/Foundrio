<?php

namespace App\Http\Controllers;

use App\Support\FoundrioData;
use Illuminate\Contracts\View\View;

class TeamController extends Controller
{
    /**
     * Show the team members published on foundrio-bd.com.
     */
    public function __invoke(FoundrioData $data): View
    {
        return view('team.index', [
            'page' => config('pages.team'),
            'members' => $data->teamMembers(),
            'company' => $data->company(),
        ]);
    }
}
