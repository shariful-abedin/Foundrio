<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UpdateCompanyLogoRequest;
use App\Services\ActivityLogger;
use App\Services\SuperAdmin\CompanyLogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CompanyLogoController extends Controller
{
    /**
     * The stored logo (re-encoded PNG), for signed-in Super Admins only.
     */
    public function show(CompanyLogo $logo): BinaryFileResponse
    {
        Gate::authorize('access-super-admin-panel');

        $path = $logo->pngPath();

        abort_if($path === null, 404);

        return response()->file($path, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(UpdateCompanyLogoRequest $request, CompanyLogo $logo, ActivityLogger $logger): RedirectResponse
    {
        $logo->store($request->file('logo'), $request->user());

        $logger->log(AuditEvent::SettingsUpdated, 'Uploaded a new company logo');

        return to_route('super-admin.settings.edit')->with('status', __('Logo updated.'));
    }

    public function destroy(Request $request, CompanyLogo $logo, ActivityLogger $logger): RedirectResponse
    {
        Gate::authorize('manage-system-settings');

        $logo->remove($request->user());

        $logger->log(AuditEvent::SettingsUpdated, 'Removed the company logo');

        return to_route('super-admin.settings.edit')->with('status', __('Logo removed.'));
    }
}
