<?php

namespace App\Services\Reports;

use App\Enums\AuditEvent;
use App\Enums\ReportType;
use App\Enums\TransactionType;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\User;
use App\Services\CompanyMetrics;
use App\Services\SuperAdmin\FinanceAnalytics;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

/**
 * Builds the Super Admin reports from live data. Each report is a snapshot
 * taken when it is generated; the financial report and the audit trail cover
 * the requested period.
 */
class ReportBuilder
{
    /**
     * Audit-trail exports stop at this many entries; the report says so.
     */
    public const MAX_ACTIVITY_ROWS = 5000;

    public function __construct(private CompanyMetrics $metrics, private FinanceAnalytics $finance) {}

    /**
     * The default period of a report: this year so far for finances, the
     * last 30 days for the audit trail.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function defaultPeriod(ReportType $type): array
    {
        return $type === ReportType::Activity
            ? [now()->subDays(29)->startOfDay(), now()->endOfDay()]
            : [now()->startOfYear(), now()->endOfDay()];
    }

    public function build(ReportType $type, ?Carbon $from = null, ?Carbon $to = null): Report
    {
        [$defaultFrom, $defaultTo] = self::defaultPeriod($type);
        $from = ($from ?? $defaultFrom)->copy()->startOfDay();
        $to = ($to ?? $defaultTo)->copy()->endOfDay();

        return match ($type) {
            ReportType::Financial => $this->financial($from, $to),
            ReportType::Projects => $this->projects(),
            ReportType::Employees => $this->employees(),
            ReportType::Activity => $this->activity($from, $to),
        };
    }

    private function financial(Carbon $from, Carbon $to): Report
    {
        $summary = $this->finance->summary($from, $to);
        $monthly = $this->finance->monthly($from, $to);

        $monthRows = $monthly->map(fn (array $month): array => [$month['label'], $month['revenue'], $month['expenses'], $month['net']])->all();
        $categoryRows = fn (TransactionType $type): array => $this->finance->byCategory($type, $from, $to)
            ->map(fn (array $row): array => [$row['category']->label(), $row['total']])->all();

        $budgets = $this->finance->projectBudgets();

        return new Report(
            type: ReportType::Financial,
            title: ReportType::Financial->label(),
            period: $this->periodLabel($from, $to),
            generatedAt: now(),
            figures: [
                ['label' => 'Revenue', 'value' => $this->money($summary['revenue'])],
                ['label' => 'Expenses', 'value' => $this->money($summary['expenses'])],
                ['label' => 'Net result', 'value' => $this->money($summary['net'])],
                ['label' => 'Ledger entries', 'value' => Number::format($summary['transactions'])],
            ],
            tables: [
                new ReportTable('Monthly results', [
                    ReportTable::column('Month', 'text', 1.2),
                    ReportTable::column('Revenue', 'money'),
                    ReportTable::column('Expenses', 'money'),
                    ReportTable::column('Net result', 'money'),
                ], $monthRows, ['Total', (float) $summary['revenue'], (float) $summary['expenses'], (float) $summary['net']]),
                new ReportTable('Revenue by category', [
                    ReportTable::column('Category', 'text', 2),
                    ReportTable::column('Total', 'money'),
                ], $categoryRows(TransactionType::Revenue)),
                new ReportTable('Expenses by category', [
                    ReportTable::column('Category', 'text', 2),
                    ReportTable::column('Total', 'money'),
                ], $categoryRows(TransactionType::Expense)),
                new ReportTable('Project budgets (all time)', [
                    ReportTable::column('Project', 'text', 2.4),
                    ReportTable::column('Status', 'text', 1.1),
                    ReportTable::column('Administrator', 'text', 1.3),
                    ReportTable::column('Budget', 'money', 1.1),
                    ReportTable::column('Payments received', 'money', 1.1),
                    ReportTable::column('Spent', 'money', 1.1),
                    ReportTable::column('Budget used', 'percent', 0.8),
                ], $budgets->map(fn (array $row): array => [
                    "{$row['project']->reference()} {$row['project']->name}",
                    $row['project']->status->label(),
                    $row['project']->manager?->name ?? 'Unassigned',
                    $row['budget'],
                    $row['revenue'],
                    $row['expenses'],
                    $row['utilization'],
                ])->all()),
            ],
        );
    }

    private function projects(): Report
    {
        $projects = Project::query()
            ->with(['manager', 'approver'])
            ->withTaskProgress()
            ->withCount('members')
            ->orderBy('name')
            ->get();

        $summary = $this->metrics->projectSummary(Project::query());

        return new Report(
            type: ReportType::Projects,
            title: ReportType::Projects->label(),
            period: 'Snapshot of '.now()->format('j M Y, H:i'),
            generatedAt: now(),
            figures: [
                ['label' => 'Projects', 'value' => Number::format($summary['total'])],
                ['label' => 'Active', 'value' => Number::format($summary['ongoing'])],
                ['label' => 'Pending', 'value' => Number::format($summary['pending'])],
                ['label' => 'Completed', 'value' => Number::format($summary['completed'])],
                ['label' => 'Awaiting approval', 'value' => Number::format(Project::query()->awaitingApproval()->count())],
                ['label' => 'Total budget', 'value' => $this->money((string) Project::query()->sum('budget'))],
            ],
            tables: [
                new ReportTable('Projects', [
                    ReportTable::column('Ref', 'text', 0.7),
                    ReportTable::column('Project', 'text', 2.2),
                    ReportTable::column('Client', 'text', 1.3),
                    ReportTable::column('Status', 'text', 1.1),
                    ReportTable::column('Administrator', 'text', 1.3),
                    ReportTable::column('Approved', 'date', 0.9),
                    ReportTable::column('Due', 'date', 0.9),
                    ReportTable::column('Budget', 'money', 1.1),
                    ReportTable::column('Progress', 'percent', 0.8),
                    ReportTable::column('Tasks', 'integer', 0.6),
                    ReportTable::column('Team', 'integer', 0.6),
                ], $projects->map(fn (Project $project): array => [
                    $project->reference(),
                    $project->name,
                    $project->client,
                    $project->status->label(),
                    $project->manager?->name ?? 'Unassigned',
                    $project->approved_at?->toDateString() ?? 'Awaiting',
                    $project->due_date?->toDateString(),
                    $project->budget === null ? null : (float) $project->budget,
                    $project->progress(),
                    (int) $project->tasks_count,
                    (int) $project->members_count,
                ])->all()),
            ],
        );
    }

    private function employees(): Report
    {
        $employees = User::query()
            ->employees()
            ->with('employeeProfile.manager')
            ->withTaskStatistics()
            ->orderBy('name')
            ->get();

        $rates = $employees->map(fn (User $employee): ?int => $employee->completionRate())->filter(fn (?int $rate): bool => $rate !== null);

        return new Report(
            type: ReportType::Employees,
            title: ReportType::Employees->label(),
            period: 'Snapshot of '.now()->format('j M Y, H:i'),
            generatedAt: now(),
            figures: [
                ['label' => 'Employees', 'value' => Number::format($employees->count())],
                ['label' => 'Active', 'value' => Number::format($employees->where('is_active', true)->count())],
                ['label' => 'Blocked', 'value' => Number::format($employees->filter->isBlocked()->count())],
                ['label' => 'Average completion', 'value' => $rates->isEmpty() ? '—' : round($rates->avg()).'%'],
            ],
            tables: [
                new ReportTable('Employees', [
                    ReportTable::column('Code', 'text', 0.8),
                    ReportTable::column('Name', 'text', 1.5),
                    ReportTable::column('Department', 'text', 1.4),
                    ReportTable::column('Designation', 'text', 1.3),
                    ReportTable::column('Administrator', 'text', 1.3),
                    ReportTable::column('Account', 'text', 0.8),
                    ReportTable::column('Assigned', 'integer', 0.7),
                    ReportTable::column('Done', 'integer', 0.6),
                    ReportTable::column('Overdue', 'integer', 0.7),
                    ReportTable::column('Completion', 'percent', 0.8),
                    ReportTable::column('On time', 'percent', 0.7),
                ], $employees->map(fn (User $employee): array => [
                    $employee->employeeProfile?->employee_code,
                    $employee->name,
                    $employee->employeeProfile?->department?->label(),
                    $employee->employeeProfile?->designation,
                    $employee->employeeProfile?->manager?->name ?? 'Unassigned',
                    match (true) {
                        $employee->isBlocked() => 'Blocked',
                        $employee->is_active => 'Active',
                        default => 'Inactive',
                    },
                    (int) $employee->assigned_tasks_count,
                    (int) $employee->done_tasks_count,
                    (int) $employee->overdue_tasks_count,
                    $employee->completionRate(),
                    $employee->onTimeRate(),
                ])->all()),
            ],
        );
    }

    private function activity(Carbon $from, Carbon $to): Report
    {
        $query = ActivityLog::query()->whereBetween('created_at', [$from, $to]);
        $total = (clone $query)->count();

        $entries = (clone $query)->with('user')->latest('id')->limit(self::MAX_ACTIVITY_ROWS)->get();

        return new Report(
            type: ReportType::Activity,
            title: ReportType::Activity->label(),
            period: $this->periodLabel($from, $to),
            generatedAt: now(),
            figures: [
                ['label' => 'Entries', 'value' => Number::format($total)],
                ['label' => 'Sensitive operations', 'value' => Number::format($entries->filter(fn (ActivityLog $entry): bool => $entry->event->isSensitive())->count())],
                ['label' => 'Failed sign-ins', 'value' => Number::format((clone $query)->where('event', AuditEvent::LoginFailed)->count())],
                ['label' => 'Staff involved', 'value' => Number::format((clone $query)->whereNotNull('user_id')->distinct()->count('user_id'))],
            ],
            tables: [
                new ReportTable('Audit trail', [
                    ReportTable::column('When', 'text', 1.2),
                    ReportTable::column('Staff member', 'text', 1.3),
                    ReportTable::column('Event', 'text', 1.6),
                    ReportTable::column('Description', 'text', 3.2),
                    ReportTable::column('IP address', 'text', 1),
                ], $entries->map(fn (ActivityLog $entry): array => [
                    $entry->created_at->format('Y-m-d H:i:s'),
                    $entry->user?->name ?? 'System / visitor',
                    $entry->event->label(),
                    $entry->description,
                    $entry->ip_address,
                ])->all()),
            ],
            note: $total > self::MAX_ACTIVITY_ROWS ? 'Showing the latest '.Number::format(self::MAX_ACTIVITY_ROWS).' of '.Number::format($total).' entries; choose a shorter period for the rest.' : null,
        );
    }

    private function periodLabel(Carbon $from, Carbon $to): string
    {
        return $from->format('j M Y').' – '.$to->format('j M Y');
    }

    private function money(string $amount): string
    {
        return 'BDT '.Number::format((float) $amount, 2);
    }
}
