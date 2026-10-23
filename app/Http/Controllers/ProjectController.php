<?php

namespace App\Http\Controllers;

use App\Support\FoundrioData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    /**
     * List the completed projects (optionally one category) followed by the
     * upcoming projects (optionally one location). Unknown filter values
     * fall back to showing everything.
     */
    public function index(Request $request, FoundrioData $data): View
    {
        $categories = $data->projectCategories();
        $activeCategory = collect($categories)->firstWhere('slug', $request->query('category'));

        $locations = $data->futureProjectLocations();
        $activeLocation = collect($locations)->firstWhere('slug', $request->query('location'));

        return view('projects.index', [
            'page' => config('pages.projects'),
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'projects' => $data->completedProjects($activeCategory['slug'] ?? null),
            'projectCount' => count($data->completedProjects()),
            'locations' => $locations,
            'activeLocation' => $activeLocation,
            'upcomingProjects' => $data->futureProjects($activeLocation['slug'] ?? null),
            'upcomingCount' => count($data->futureProjects()),
        ]);
    }

    /**
     * Show one completed project with its published details and gallery.
     */
    public function show(FoundrioData $data, string $slug): View
    {
        $project = $data->findCompletedProject($slug) ?? abort(404);

        $projects = $data->completedProjects();
        $position = (int) array_search($project['slug'], array_column($projects, 'slug'), true);

        return view('projects.show', [
            'project' => $project,
            'previous' => $projects[$position - 1] ?? null,
            'next' => $projects[$position + 1] ?? null,
        ]);
    }
}
