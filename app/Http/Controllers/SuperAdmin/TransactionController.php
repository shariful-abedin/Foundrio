<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\AuditEvent;
use App\Enums\TransactionCategory;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DestroyFinancialTransactionRequest;
use App\Http\Requests\Admin\StoreFinancialTransactionRequest;
use App\Models\FinancialTransaction;
use App\Models\Project;
use App\Services\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Number;
use Illuminate\Validation\Rule;

/**
 * The company ledger: budgets' counterpart. Payments received are revenue
 * entries, spending is expense entries; both can be tied to a project.
 * Entries are voided (soft deleted), never erased.
 */
class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', FinancialTransaction::class);

        /** @var array{search?: string, type?: string, category?: string, project?: string, from?: string, to?: string} $filters */
        $filters = Validator::make($request->query(), [
            'search' => ['string', 'max:100'],
            'type' => [Rule::enum(TransactionType::class)],
            'category' => [Rule::enum(TransactionCategory::class)],
            'project' => ['integer'],
            'from' => ['date_format:Y-m-d'],
            'to' => ['date_format:Y-m-d'],
        ])->valid();

        $search = $filters['search'] ?? '';
        $type = TransactionType::tryFrom($filters['type'] ?? '');
        $category = TransactionCategory::tryFrom($filters['category'] ?? '');
        $projectId = isset($filters['project']) ? (int) $filters['project'] : null;
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;

        $transactions = FinancialTransaction::query()
            ->with(['creator', 'project'])
            ->when($search !== '', fn (Builder $query) => $query->where('description', 'like', "%{$search}%"))
            ->when($type, fn (Builder $query, TransactionType $type) => $query->where('type', $type))
            ->when($category, fn (Builder $query, TransactionCategory $category) => $query->where('category', $category))
            ->when($projectId, fn (Builder $query, int $projectId) => $query->where('project_id', $projectId))
            ->when($from, fn (Builder $query, string $from) => $query->whereDate('transaction_date', '>=', $from))
            ->when($to, fn (Builder $query, string $to) => $query->whereDate('transaction_date', '<=', $to))
            ->latest('transaction_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('super-admin.finance.transactions', [
            'transactions' => $transactions,
            'search' => $search,
            'type' => $type,
            'category' => $category,
            'projectId' => $projectId,
            'from' => $from,
            'to' => $to,
            'types' => TransactionType::options(),
            'categories' => TransactionCategory::options(),
            'projects' => Project::query()->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', FinancialTransaction::class);

        return view('super-admin.finance.create', [
            'types' => TransactionType::options(),
            'categories' => TransactionCategory::groupedOptions(),
            'projects' => Project::query()->orderBy('name')->pluck('name', 'id')->all(),
            'selectedType' => TransactionType::tryFrom($request->string('type')->toString())?->value,
            'selectedProject' => $request->integer('project') ?: null,
        ]);
    }

    public function store(StoreFinancialTransactionRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $transaction = new FinancialTransaction($request->validated());
        $transaction->created_by = $request->user()->id;
        $transaction->save();

        $logger->log(
            AuditEvent::TransactionRecorded,
            "Recorded {$transaction->type->label()} {$transaction->reference()} of BDT {$transaction->amount}",
            $transaction,
            ['type' => $transaction->type->value, 'amount' => $transaction->amount, 'project_id' => $transaction->project_id],
        );

        return to_route('super-admin.finance.transactions.index')->with('status', __(':type of :amount recorded.', [
            'type' => $transaction->type->label(),
            'amount' => Number::currency((float) $transaction->amount, 'BDT'),
        ]));
    }

    public function destroy(DestroyFinancialTransactionRequest $request, FinancialTransaction $transaction, ActivityLogger $logger): RedirectResponse
    {
        $transaction->delete();

        $logger->log(
            AuditEvent::TransactionVoided,
            "Voided {$transaction->type->label()} {$transaction->reference()} of BDT {$transaction->amount}",
            $transaction,
            ['type' => $transaction->type->value, 'amount' => $transaction->amount],
        );

        return to_route('super-admin.finance.transactions.index')->with('status', __('Entry :reference was voided.', ['reference' => $transaction->reference()]));
    }
}
