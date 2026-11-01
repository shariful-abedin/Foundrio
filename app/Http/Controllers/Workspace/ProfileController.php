<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    /**
     * The signed-in staff member's own account and staff details.
     */
    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('workspace.profile', [
            'user' => $user->load('employeeProfile.manager'),
        ]);
    }

    /**
     * Update the details staff may change themselves: their name and, for
     * employees, their contact details and short bio.
     */
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->fill($request->safe()->only(['name']))->save();
        $user->employeeProfile?->fill($request->safe()->only(['phone', 'address', 'bio']))->save();

        return to_route('workspace.profile.show')->with('status', __('Your profile has been saved.'));
    }
}
