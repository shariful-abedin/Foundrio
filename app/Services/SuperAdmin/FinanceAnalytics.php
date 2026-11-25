<?php

namespace App\Services\SuperAdmin;

use App\Enums\TransactionCategory;
use App\Enums\TransactionType;
use App\Models\FinancialTransaction;
use App\Models\Project;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Company-wide financial figures for the Super Admin panel and its reports,
 * computed from the ledger (financial_transactions) and project budgets.
 * Voided (soft-deleted) entries are never counted.
 */
class FinanceAnalytics
{
    /**
     * Totals for a period (or all time) as exact decimal strings.
     *
     * @return array{revenue: string, expenses: string, net: string, transactions: int}
     */
    public function summary(?Carbon $from = null, ?Carbon $to = null): array
    {
        $totals = $this->ledger($from, $to)->toBase()
            ->selectRaw('type, sum(amount) as total, count(*) as entries')
            ->groupBy('type')
            ->get()
            ->keyBy('type');

        $revenue = $this->decimal($totals[TransactionType::Revenue->value]->total ?? 0);
        $expenses = $this->decimal($totals[TransactionType::Expense->value]->total ?? 0);

        return [
            'revenue' => (string) $revenue,
            'expenses' => (string) $expenses,
            'net' => (string) $revenue->minus($expenses),
            'transactions' => (int) $totals->sum('entries'),
        ];
    }

    /**
     * Revenue, expenses and net result for every calendar month from $from
     * to $to (at most 36), oldest first; months without entries included.
     *
     * @return Collection<int, array{key: string, label: string, revenue: float, expenses: float, net: float}>
     */
    public function monthly(Carbon $from, Carbon $to): Collection
    {
        $start = $from->copy()->startOfMonth();
        $end = $to->copy()->endOfMonth();
        $months = min(36, (int) $start->diffInMonths($end->copy()->startOfMonth()) + 1);

        $entries = $this->ledger($start, $end)
            ->get(['type', 'amount', 'transaction_date'])
            ->groupBy(fn (FinancialTransaction $entry): string => $entry->transaction_date->format('Y-m'));

        return collect(range(0, $months - 1))->map(function (int $offset) use ($start, $entries): array {
            $month = $start->copy()->addMonths($offset);
            $records = $entries->get($month->format('Y-m'), collect());

            $revenue = round((float) $records->where('type', TransactionType::Revenue)->sum('amount'), 2);
            $expenses = round((float) $records->where('type', TransactionType::Expense)->sum('amount'), 2);

            return [
                'key' => $month->format('Y-m'),
                'label' => $month->format('M ’y'),
                'revenue' => $revenue,
                'expenses' => $expenses,
                'net' => round($revenue - $expenses, 2),
            ];
        });
    }

    /**
     * Totals per category of one type, largest first.
     *
     * @return Collection<int, array{category: TransactionCategory, total: float}>
     */
    public function byCategory(TransactionType $type, ?Carbon $from = null, ?Carbon $to = null): Collection
    {
        return $this->ledger($from, $to)->toBase()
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

    /**
     * Every project with its budget, the payments received (revenue) and the
     * money spent (expenses) recorded against it, and how much of the budget
     * has been used. Projects over budget come first.
     *
     * @return Collection<int, array{project: Project, budget: float|null, revenue: float, expenses: float, net: float, utilization: int|null, over_budget: bool}>
     */
    public function projectBudgets(): Collection
    {
        return Project::query()
            ->with('manager')
            ->withSum(['transactions as revenue_total' => fn (Builder $query) => $query->where('type', TransactionType::Revenue)], 'amount')
            ->withSum(['transactions as expense_total' => fn (Builder $query) => $query->where('type', TransactionType::Expense)], 'amount')
            ->orderBy('name')
            ->get()
            ->map(function (Project $project): array {
                $budget = $project->budget === null ? null : (float) $project->budget;
                $revenue = round((float) $project->revenue_total, 2);
                $expenses = round((float) $project->expense_total, 2);
                $utilization = $budget !== null && $budget > 0 ? (int) round($expenses / $budget * 100) : null;

                return [
                    'project' => $project,
                    'budget' => $budget,
                    'revenue' => $revenue,
                    'expenses' => $expenses,
                    'net' => round($revenue - $expenses, 2),
                    'utilization' => $utilization,
                    'over_budget' => $budget !== null && $expenses > $budget,
                ];
            })
            ->sortBy([
                fn (array $a, array $b): int => $b['over_budget'] <=> $a['over_budget'],
                fn (array $a, array $b): int => ($b['utilization'] ?? -1) <=> ($a['utilization'] ?? -1),
            ])
            ->values();
    }

    /**
     * @return Builder<FinancialTransaction>
     */
    private function ledger(?Carbon $from, ?Carbon $to): Builder
    {
        return FinancialTransaction::query()
            ->when($from, fn (Builder $query, Carbon $from) => $query->whereDate('transaction_date', '>=', $from->toDateString()))
            ->when($to, fn (Builder $query, Carbon $to) => $query->whereDate('transaction_date', '<=', $to->toDateString()));
    }

    private function decimal(int|float|string|null $value): BigDecimal
    {
        return BigDecimal::of((string) ($value ?? 0))->toScale(2, RoundingMode::HalfUp);
    }
}
