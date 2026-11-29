<?php

namespace App\Enums;

/**
 * Events recorded in the audit log. Values are stable identifiers stored in
 * the database, so existing values must never be renamed.
 */
enum AuditEvent: string
{
    case Login = 'auth.login';
    case LoginFailed = 'auth.login_failed';
    case Logout = 'auth.logout';
    case Lockout = 'auth.lockout';
    case PasswordChanged = 'auth.password_changed';
    case PasswordReset = 'auth.password_reset';
    case TwoFactorEnabled = 'auth.two_factor_enabled';
    case TwoFactorDisabled = 'auth.two_factor_disabled';

    case EmployeeCreated = 'employee.created';
    case EmployeeUpdated = 'employee.updated';
    case EmployeeDeactivated = 'employee.deactivated';
    case EmployeeActivated = 'employee.activated';
    case EmployeeDeleted = 'employee.deleted';
    case EmployeeTransferred = 'employee.transferred';

    case DesignationCreated = 'designation.created';
    case DesignationUpdated = 'designation.updated';
    case DesignationDeleted = 'designation.deleted';

    case AdminCreated = 'admin.created';
    case AdminUpdated = 'admin.updated';
    case AdminDeactivated = 'admin.deactivated';
    case AdminActivated = 'admin.activated';
    case AdminDeleted = 'admin.deleted';
    case AdminPasswordReset = 'admin.password_reset';

    case TaskCreated = 'task.created';
    case TaskUpdated = 'task.updated';
    case TaskDeleted = 'task.deleted';
    case TaskAssigned = 'task.assigned';
    case TaskUnassigned = 'task.unassigned';
    case TaskStatusChanged = 'task.status_changed';
    case TaskProofUploaded = 'task.proof_uploaded';
    case TaskApproved = 'task.approved';
    case TaskRevisionRequested = 'task.revision_requested';
    case TaskAttachmentUploaded = 'task.attachment_uploaded';
    case TaskAttachmentDeleted = 'task.attachment_deleted';
    case TaskCommented = 'task.commented';
    case TaskUpdatePosted = 'task.update_posted';

    case ProjectCreated = 'project.created';
    case ProjectUpdated = 'project.updated';
    case ProjectDeleted = 'project.deleted';
    case ProjectTeamChanged = 'project.team_changed';
    case ProjectUpdatePosted = 'project.update_posted';
    case ProjectApproved = 'project.approved';
    case ProjectReassigned = 'project.reassigned';
    case ProjectOverridden = 'project.overridden';
    case ProjectClosed = 'project.closed';

    case TransactionRecorded = 'finance.transaction_recorded';
    case TransactionVoided = 'finance.transaction_voided';

    case ServiceCreated = 'service.created';
    case ServiceUpdated = 'service.updated';
    case ServiceDeleted = 'service.deleted';

    case ContentUpdated = 'content.updated';

    case InquiryStatusChanged = 'inquiry.status_changed';
    case InquiryDeleted = 'inquiry.deleted';

    case PermissionsUpdated = 'permission.updated';

    case SettingsUpdated = 'settings.updated';
    case MailSettingsUpdated = 'settings.mail_updated';
    case MailTestSent = 'settings.mail_test_sent';

    case SecurityRulesUpdated = 'security.rules_updated';
    case AccountBlocked = 'security.account_blocked';
    case AccountUnblocked = 'security.account_unblocked';
    case SessionsRevoked = 'security.sessions_revoked';

    case BackupCreated = 'backup.created';
    case BackupUploaded = 'backup.uploaded';
    case BackupDownloaded = 'backup.downloaded';
    case BackupDeleted = 'backup.deleted';
    case BackupRestored = 'backup.restored';

    case ReportExported = 'report.exported';

    public function label(): string
    {
        return ucfirst(str_replace(['.', '_'], [' — ', ' '], $this->value));
    }

    /**
     * The area of the application the event belongs to, e.g. "task".
     */
    public function group(): string
    {
        return strtok($this->value, '.');
    }

    /**
     * Event groups for filtering the audit log.
     *
     * @return array<string, string> group => label
     */
    public static function groupOptions(): array
    {
        return [
            'auth' => 'Sign-in & security',
            'admin' => 'Administrator accounts',
            'employee' => 'Employee accounts',
            'designation' => 'Designations',
            'project' => 'Projects',
            'task' => 'Tasks',
            'finance' => 'Finance',
            'inquiry' => 'Inquiries',
        ];
    }

    /**
     * Every event group, for the Super Admin audit log: the groups above plus
     * the areas only the Super Admin panel writes to.
     *
     * @return array<string, string> group => label
     */
    public static function allGroupOptions(): array
    {
        return [
            ...self::groupOptions(),
            'permission' => 'Permissions',
            'security' => 'Security controls',
            'settings' => 'System settings',
            'backup' => 'Backups',
            'report' => 'Reports & exports',
        ];
    }

    /**
     * Events about sensitive Super Admin operations, highlighted in the
     * audit log.
     */
    public function isSensitive(): bool
    {
        return in_array($this->group(), ['permission', 'security', 'settings', 'backup'], true)
            || in_array($this, [self::AdminDeleted, self::AdminPasswordReset, self::EmployeeDeleted, self::ProjectDeleted, self::TransactionVoided], true);
    }

    public function isSecurityEvent(): bool
    {
        return str_starts_with($this->value, 'auth.');
    }
}
