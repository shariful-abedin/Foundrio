<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UpdateCompanySettingsRequest;
use App\Http\Requests\SuperAdmin\UpdateNotificationSettingsRequest;
use App\Services\ActivityLogger;
use App\Services\SuperAdmin\CompanyLogo;
use App\Services\SystemSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * System settings: company details and logo, notifications and the email
 * server. Secrets are never sent back to the browser: the page only learns
 * whether a password is stored.
 */
class SettingsController extends Controller
{
    public function edit(SystemSettings $settings, CompanyLogo $logo): View
    {
        Gate::authorize('manage-system-settings');

        return view('super-admin.settings.edit', [
            'company' => [
                'name' => $settings->get('company.name'),
                'email' => $settings->get('company.email'),
                'phone' => $settings->get('company.phone'),
                'address' => $settings->get('company.address'),
                'website' => $settings->get('company.website'),
            ],
            'logoVersion' => $logo->version(),
            'notifications' => [
                'security_alerts' => $settings->notifies('security_alerts'),
                'project_approvals' => $settings->notifies('project_approvals'),
                'email_copies' => $settings->notifies('email_copies'),
            ],
            'mail' => [
                'enabled' => (bool) $settings->get('mail.enabled'),
                'in_use' => $settings->usesCustomMailServer(),
                'host' => $settings->get('mail.host'),
                'port' => $settings->get('mail.port'),
                'encryption' => $settings->get('mail.encryption'),
                'username' => $settings->get('mail.username'),
                'has_password' => $settings->hasSecret('mail.password'),
                'from_address' => $settings->get('mail.from_address'),
                'from_name' => $settings->get('mail.from_name'),
            ],
            'defaultMailer' => (string) config('mail.default'),
        ]);
    }

    public function updateCompany(UpdateCompanySettingsRequest $request, SystemSettings $settings, ActivityLogger $logger): RedirectResponse
    {
        $changed = $settings->put([
            'company.name' => $request->validated('name'),
            'company.email' => $request->validated('email'),
            'company.phone' => $request->validated('phone'),
            'company.address' => $request->validated('address'),
            'company.website' => $request->validated('website'),
        ], $request->user());

        if ($changed !== []) {
            $logger->log(AuditEvent::SettingsUpdated, 'Updated the company details', properties: ['changed' => $changed]);
        }

        return to_route('super-admin.settings.edit')->with('status', __('Company details saved.'));
    }

    public function updateNotifications(UpdateNotificationSettingsRequest $request, SystemSettings $settings, ActivityLogger $logger): RedirectResponse
    {
        $values = [
            'notifications.security_alerts' => $request->boolean('security_alerts'),
            'notifications.project_approvals' => $request->boolean('project_approvals'),
            'notifications.email_copies' => $request->boolean('email_copies'),
        ];

        // `false` is a real value here, not "remove the setting".
        $changed = $settings->put(array_map(fn (bool $value): int => (int) $value, $values), $request->user());

        if ($changed !== []) {
            $logger->log(AuditEvent::SettingsUpdated, 'Updated the notification settings', properties: ['settings' => $values]);
        }

        return redirect()->to(route('super-admin.settings.edit').'#notifications')->with('status', __('Notification settings saved.'));
    }
}
