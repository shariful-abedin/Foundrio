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

    case AdminCreated = 'admin.created';
    case AdminUpdated = 'admin.updated';
    case AdminDeactivated = 'admin.deactivated';
    case AdminActivated = 'admin.activated';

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

    case TransactionRecorded = 'finance.transaction_recorded';
    case TransactionVoided = 'finance.transaction_voided';

    case ServiceCreated = 'service.created';
    case ServiceUpdated = 'service.updated';
    case ServiceDeleted = 'service.deleted';

    case ContentUpdated = 'content.updated';

    case InquiryStatusChanged = 'inquiry.status_changed';
    case InquiryDeleted = 'inquiry.deleted';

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
            'project' => 'Projects',
            'task' => 'Tasks',
            'finance' => 'Finance',
            'inquiry' => 'Inquiries',
        ];
    }

    public function isSecurityEvent(): bool
    {
        return str_starts_with($this->value, 'auth.');
    }
}
