<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Department;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DestroyDesignationRequest;
use App\Http\Requests\Admin\StoreDesignationRequest;
use App\Http\Requests\Admin\UpdateDesignationRequest;
use App\Models\Designation;
use App\Services\DesignationCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * The job titles offered when adding or editing an employee. Every
 * administrator sees and uses the same company-wide list.
 */
class DesignationController extends Controller
{
    /**
     * Every designation grouped by department, with how many employees
     * hold each one.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Designation::class);

        $search = $request->string('search')->limit(100, '')->trim()->toString();

        $designations = Designation::query()
            ->withCount('employeeProfiles')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->ordered()
            ->get();

        return view('admin.designations.index', [
            'groups' => $designations->groupBy(fn (Designation $designation): string => $designation->department->label()),
            'search' => $search,
            'total' => $search === '' ? $designations->count() : Designation::query()->count(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Designation::class);

        return view('admin.designations.create', [
            'departments' => Department::options(),
            'selectedDepartment' => $request->enum('department', Department::class)?->value,
        ]);
    }

    public function store(StoreDesignationRequest $request, DesignationCatalog $catalog): RedirectResponse
    {
        ['name' => $name, 'department' => $department] = $request->designation();
        $catalog->create($request->user(), $name, $department);

        return to_route('admin.designations.index')->with('status', __('“:name” was added to the designations.', ['name' => $name]));
    }

    public function edit(Designation $designation): View
    {
        Gate::authorize('update', $designation);

        return view('admin.designations.edit', [
            'designation' => $designation->loadCount('employeeProfiles'),
            'departments' => Department::options(),
        ]);
    }

    public function update(UpdateDesignationRequest $request, Designation $designation, DesignationCatalog $catalog): RedirectResponse
    {
        ['name' => $name, 'department' => $department] = $request->designation();
        $renamedEmployees = $catalog->update($request->user(), $designation, $name, $department);

        $status = $renamedEmployees > 0
            ? trans_choice('{1} Designation saved. :count employee now has the new title.|[2,*] Designation saved. :count employees now have the new title.', $renamedEmployees)
            : __('Designation saved.');

        return to_route('admin.designations.index')->with('status', $status);
    }

    public function destroy(DestroyDesignationRequest $request, Designation $designation, DesignationCatalog $catalog): RedirectResponse
    {
        $catalog->delete($request->user(), $designation);

        return to_route('admin.designations.index')->with('status', __('“:name” was deleted.', ['name' => $designation->name]));
    }
}
