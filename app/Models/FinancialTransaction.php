<?php

namespace App\Models;

use App\Enums\TransactionCategory;
use App\Enums\TransactionType;
use Database\Factories\FinancialTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A revenue or expense record. Only super administrators can see or change
 * the ledger. `created_by` is set from the signed-in user, never from input.
 */
#[Fillable(['type', 'category', 'amount', 'description', 'transaction_date', 'project_id'])]
class FinancialTransaction extends Model
{
    /** @use HasFactory<FinancialTransactionFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'category' => TransactionCategory::class,
            'amount' => 'decimal:2',
            'transaction_date' => 'date',
        ];
    }

    /**
     * Short identifier shown to staff, e.g. "TX-0042".
     */
    public function reference(): string
    {
        return 'TX-'.str_pad((string) $this->getKey(), 4, '0', STR_PAD_LEFT);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    /**
     * @param  Builder<FinancialTransaction>  $query
     */
    #[Scope]
    protected function revenue(Builder $query): void
    {
        $query->where('type', TransactionType::Revenue);
    }

    /**
     * @param  Builder<FinancialTransaction>  $query
     */
    #[Scope]
    protected function expenses(Builder $query): void
    {
        $query->where('type', TransactionType::Expense);
    }
}
