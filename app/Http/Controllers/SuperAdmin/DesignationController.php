<?php

namespace App\Http\Controllers\SuperAdmin;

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
 * The designation list in the Super Admin panel: the same list, validation
 * and audit trail as the admin panel's page (Admin\DesignationController),
 * shown in this panel's layout.
 */
class DesignationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Designation::class);

        $search = $request->string('search')->limit(100, '')->trim()->toString();
        $department = $request->enum('department', Department::class);

        $designations = Designation::query()
            ->withCount('employeeProfiles')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->when($department, fn ($query) => $query->where('department', $department))
            ->ordered()
            ->get();

        return view('super-admin.designations.index', [
            'groups' => $designations->groupBy(fn (Designation $designation): string => $designation->department->label()),
            'search' => $search,
            'department' => $department?->value,
            'departments' => Department::options(),
            'totals' => [
                'all' => Designation::query()->count(),
                'in_use' => Designation::query()->has('employeeProfiles')->count(),
                'departments' => count(Department::cases()),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Designation::class);

        return view('super-admin.designations.create', [
            'departments' => Department::options(),
            'selectedDepartment' => $request->enum('department', Department::class)?->value,
        ]);
    }

    public function store(StoreDesignationRequest $request, DesignationCatalog $catalog): RedirectResponse
    {
        ['name' => $name, 'department' => $department] = $request->designation();
        $catalog->create($request->user(), $name, $department);

        return to_route('super-admin.designations.index')->with('status', __('“:name” was added to the designations.', ['name' => $name]));
    }

    public function edit(Designation $designation): View
    {
        Gate::authorize('update', $designation);

        return view('super-admin.designations.edit', [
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

        return to_route('super-admin.designations.index')->with('status', $status);
    }

    public function destroy(DestroyDesignationRequest $request, Designation $designation, DesignationCatalog $catalog): RedirectResponse
    {
        $catalog->delete($request->user(), $designation);

        return to_route('super-admin.designations.index')->with('status', __('“:name” was deleted.', ['name' => $designation->name]));
    }
}
