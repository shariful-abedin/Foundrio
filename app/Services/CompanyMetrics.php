<?php

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Enums\TransactionCategory;
use App\Enums\TransactionType;
use App\Models\FinancialTransaction;
use App\Models\Project;
use App\Models\Task;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Aggregate figures for the dashboards and reports. Each method takes an
 * already scoped query, so the same code serves the company-wide view of a
 * super administrator and the narrower view of an administrator.
 */
class CompanyMetrics
{
    /**
     * Task totals in one query.
     *
     * @param  Builder<Task>  $tasks
     * @return array{total: int, open: int, in_progress: int, done: int, overdue: int}
     */
    public function taskSummary(Builder $tasks): array
    {
        $open = TaskStatus::openStatuses();
        $done = TaskStatus::doneStatuses();
        $openPlaceholders = implode(', ', array_fill(0, count($open), '?'));
        $donePlaceholders = implode(', ', array_fill(0, count($done), '?'));

        $row = (clone $tasks)->toBase()
            ->selectRaw(
                "count(*) as total,
                sum(case when status in ({$openPlaceholders}) then 1 else 0 end) as open,
                sum(case when status = ? then 1 else 0 end) as in_progress,
                sum(case when status in ({$donePlaceholders}) then 1 else 0 end) as done,
                sum(case when status in ({$openPlaceholders}) and deadline < ? then 1 else 0 end) as overdue",
                [
                    ...array_map(fn (TaskStatus $status) => $status->value, $open),
                    TaskStatus::InProgress->value,
                    ...array_map(fn (TaskStatus $status) => $status->value, $done),
                    ...array_map(fn (TaskStatus $status) => $status->value, $open),
                    now(),
                ],
            )
            ->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'open' => (int) ($row->open ?? 0),
            'in_progress' => (int) ($row->in_progress ?? 0),
            'done' => (int) ($row->done ?? 0),
            'overdue' => (int) ($row->overdue ?? 0),
        ];
    }

    /**
     * Number of tasks in every status, including statuses with none.
     *
     * @param  Builder<Task>  $tasks
     * @return array<string, int> status value => count
     */
    public function tasksByStatus(Builder $tasks): array
    {
        $counts = (clone $tasks)->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return collect(TaskStatus::cases())
            ->mapWithKeys(fn (TaskStatus $status): array => [$status->value => (int) ($counts[$status->value] ?? 0)])
            ->all();
    }

    /**
     * @param  Builder<Project>  $projects
     * @return array{total: int, pending: int, ongoing: int, completed: int}
     */
    public function projectSummary(Builder $projects): array
    {
        $counts = (clone $projects)->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn (int|string $count): int => (int) $count);

        return [
            'total' => $counts->sum(),
            'pending' => $counts[ProjectStatus::Pending->value] ?? 0,
            'ongoing' => collect(ProjectStatus::ongoingStatuses())->sum(fn (ProjectStatus $status): int => $counts[$status->value] ?? 0),
            'completed' => $counts[ProjectStatus::Completed->value] ?? 0,
        ];
    }

    /**
     * Ledger totals as exact decimal strings. Balance = revenue − expenses.
     *
     * @return array{revenue: string, expenses: string, balance: string}
     */
    public function financialSummary(): array
    {
        $totals = FinancialTransaction::query()->toBase()
            ->selectRaw('type, sum(amount) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $revenue = $this->decimal($totals[TransactionType::Revenue->value] ?? 0);
        $expenses = $this->decimal($totals[TransactionType::Expense->value] ?? 0);

        return [
            'revenue' => (string) $revenue,
            'expenses' => (string) $expenses,
            'balance' => (string) $revenue->minus($expenses),
        ];
    }

    /**
     * Revenue, expenses and net result per calendar month, oldest first,
     * ending with the current month. Months without records are included.
     *
     * @return Collection<int, array{month: Carbon, label: string, revenue: float, expenses: float, net: float}>
     */
    public function monthlyFinancials(int $months = 6): Collection
    {
        $start = now()->startOfMonth()->subMonths($months - 1);

        $totals = FinancialTransaction::query()
            ->whereDate('transaction_date', '>=', $start)
            ->get(['type', 'amount', 'transaction_date'])
            ->groupBy(fn (FinancialTransaction $transaction): string => $transaction->transaction_date->format('Y-m'));

        return collect(range(0, $months - 1))->map(function (int $offset) use ($start, $totals): array {
            $month = $start->copy()->addMonths($offset);
            $records = $totals->get($month->format('Y-m'), collect());

            $revenue = (float) $records->where('type', TransactionType::Revenue)->sum('amount');
            $expenses = (float) $records->where('type', TransactionType::Expense)->sum('amount');

            return [
                'month' => $month,
                'label' => $month->format('M ’y'),
                'revenue' => round($revenue, 2),
                'expenses' => round($expenses, 2),
                'net' => round($revenue - $expenses, 2),
            ];
        });
    }

    /**
     * Totals per category of one transaction type, largest first.
     *
     * @return Collection<int, array{category: TransactionCategory, total: float}>
     */
    public function totalsByCategory(TransactionType $type): Collection
    {
        return FinancialTransaction::query()->toBase()
            ->where('type', $type->value)
            ->selectRaw('category, sum(amount) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get()
            ->map(fn (object $row): array => [
                'category' => TransactionCategory::from($row->category),
                'total' => round((float) $row->total, 2),
            ]);
    }

    private function decimal(int|float|string|null $value): BigDecimal
    {
        return BigDecimal::of((string) ($value ?? 0))->toScale(2, RoundingMode::HalfUp);
    }
}
