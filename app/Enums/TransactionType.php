<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum TransactionType: string
{
    use HasOptions;

    case Revenue = 'revenue';
    case Expense = 'expense';

    public function label(): string
    {
        return match ($this) {
            self::Revenue => 'Revenue',
            self::Expense => 'Expense',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Revenue => 'success',
            self::Expense => 'danger',
        };
    }
}
