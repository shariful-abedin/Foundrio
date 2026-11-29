<?php

namespace App\Http\Controllers\Employee;

use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\CompanyMetrics;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * The employee's own work only: their task totals, what is due next,
     * the projects they are involved in and their latest notifications.
     */
    public function __invoke(Request $request, CompanyMetrics $metrics): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('employee.dashboard', [
            'user' => $user,
            'summary' => $metrics->taskSummary(Task::query()->assignedTo($user)),
            'tasksByStatus' => $metrics->tasksByStatus(Task::query()->assignedTo($user)),
            'upcomingTasks' => Task::query()->assignedTo($user)->open()->with('project')->byUrgency()->limit(6)->get(),
            'currentProjects' => Project::query()
                ->involving($user)
                ->where('status', '!=', ProjectStatus::Completed)
                ->withCount(['tasks as my_open_tasks_count' => fn ($tasks) => $tasks->assignedTo($user)->open()])
                ->orderBy('name')
                ->get(),
            'notifications' => $user->notifications()->limit(5)->get(),
        ]);
    }
}
