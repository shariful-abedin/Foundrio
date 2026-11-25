<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Models\FinancialTransaction;
use App\Services\SuperAdmin\FinanceAnalytics;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class FinanceController extends Controller
{
    /**
     * Financial overview for a chosen period (this year by default): totals,
     * the monthly trend, revenue and expenses by category, and every
     * project's budget against its payments and spending.
     */
    public function __invoke(Request $request, FinanceAnalytics $finance): View
    {
        Gate::authorize('viewAny', FinancialTransaction::class);

        /** @var array{from?: string, to?: string} $filters */
        $filters = Validator::make($request->query(), [
            'from' => ['date_format:Y-m-d'],
            'to' => ['date_format:Y-m-d'],
        ])->valid();

        $from = isset($filters['from']) ? Carbon::parse($filters['from']) : now()->startOfYear();
        $to = isset($filters['to']) ? Carbon::parse($filters['to']) : now();

        if ($to->lessThan($from)) {
            [$from, $to] = [$to, $from];
        }

        return view('super-admin.finance.index', [
            'from' => $from,
            'to' => $to,
            'summary' => $finance->summary($from, $to),
            'allTime' => $finance->summary(),
            'monthly' => $finance->monthly($from, $to),
            'revenueByCategory' => $finance->byCategory(TransactionType::Revenue, $from, $to),
            'expensesByCategory' => $finance->byCategory(TransactionType::Expense, $from, $to),
            'budgets' => $finance->projectBudgets(),
        ]);
    }
}
