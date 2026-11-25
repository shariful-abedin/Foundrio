<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UpdateMailSettingsRequest;
use App\Mail\SystemTestMail;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\SystemSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * The SMTP server for application email. The password is encrypted at rest,
 * never shown again and never written to the audit log.
 */
class MailSettingsController extends Controller
{
    public function update(UpdateMailSettingsRequest $request, SystemSettings $settings, ActivityLogger $logger): RedirectResponse
    {
        $values = [
            'mail.enabled' => (int) $request->boolean('enabled'),
            'mail.host' => $request->validated('host'),
            'mail.port' => (int) $request->validated('port'),
            'mail.encryption' => $request->validated('encryption'),
            'mail.username' => $request->validated('username'),
            'mail.from_address' => $request->validated('from_address'),
            'mail.from_name' => $request->validated('from_name'),
        ];

        // Write-only: an empty field keeps the stored password.
        if ($request->boolean('forget_password')) {
            $values['mail.password'] = null;
        } elseif (filled($request->validated('password'))) {
            $values['mail.password'] = (string) $request->validated('password');
        }

        $changed = $settings->put($values, $request->user());

        if ($changed !== []) {
            $logger->log(AuditEvent::MailSettingsUpdated, 'Updated the email server settings', properties: [
                'changed' => $changed,
                'enabled' => $request->boolean('enabled'),
                'host' => $request->validated('host'),
            ]);
        }

        return redirect()->to(route('super-admin.settings.edit').'#mail')->with('status', $request->boolean('enabled') && ! $settings->usesCustomMailServer()
            ? __('Saved, but the server is not in use yet: it needs a host and a sender address.')
            : __('Email server settings saved.'));
    }

    /**
     * Send a test message to the signed-in Super Admin through the stored
     * server (even before it is switched on), so it can be checked first.
     */
    public function test(Request $request, SystemSettings $settings, ActivityLogger $logger): RedirectResponse
    {
        Gate::authorize('manage-system-settings');

        /** @var User $user */
        $user = $request->user();

        if (blank($settings->get('mail.host')) || blank($settings->get('mail.from_address'))) {
            return redirect()->to(route('super-admin.settings.edit').'#mail')->withErrors(['mail_test' => __('Save a host and a sender address first.')]);
        }

        config(['mail.mailers.system_smtp_test' => $settings->smtpMailerConfig()]);

        try {
            Mail::mailer('system_smtp_test')->to($user->email)->send(new SystemTestMail($settings->mailFrom(), $user->name));
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->to(route('super-admin.settings.edit').'#mail')->withErrors(['mail_test' => __('The test email could not be sent. Check the host, port, encryption and credentials. (:reason)', [
                'reason' => class_basename($exception),
            ])]);
        }

        $logger->log(AuditEvent::MailTestSent, 'Sent a test email through the stored email server', properties: ['host' => $settings->get('mail.host')]);

        return redirect()->to(route('super-admin.settings.edit').'#mail')->with('status', __('Test email sent to :email.', ['email' => $user->email]));
    }
}
